<?php
/**
 * SMCstylus_MainCore – runs a claim/process loop under a non-blocking lock and a wall-clock budget.
 *
 * Built for cron and CLI drains: one run at a time per lock name, never longer than the budget (checked between
 * batches and between items, so a run overshoots by at most one item), a failing item never stops the batch.
 * The lock is released in finally; it is only released when this run took it.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Job;

use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Lock\LockManagerInterface;
use SMCstylus\MainCore\Logger\LoggerManager;

class BoundedRun
{
    public function __construct(
        private readonly LockManagerInterface $lockManager,
        private readonly ManagerInterface $eventManager,
        private readonly LoggerManager $loggerManager
    ) {
    }

    /**
     * @param callable():array $claimBatch  returns the next items, an empty array when none are left
     * @param callable(mixed):void $processItem
     * @param (callable():bool)|null $preflight  false stops the run before the next batch is claimed
     * @param (callable(mixed, \Throwable):void)|null $onFailure
     * @param string|null $jobCode  reported with the run; defaults to the lock name
     */
    public function execute(
        string $lockName,
        int $budgetSeconds,
        callable $claimBatch,
        callable $processItem,
        ?callable $preflight = null,
        ?callable $onFailure = null,
        ?string $jobCode = null
    ): RunSummary {
        $result = $this->run($lockName, $budgetSeconds, $claimBatch, $processItem, $preflight, $onFailure);
        // every returned run is reported, including the one stopped by the lock; a listener never changes the result
        try {
            $this->eventManager->dispatch('smcstylus_job_run_after', [
                'job_code' => $jobCode ?? $lockName,
                'summary' => $result,
            ]);
        } catch (\Throwable $e) {
            $this->loggerManager->getForModule('SMCstylus_MainCore')->error(
                'smcstylus_job_run_after listener failed: ' . $e->getMessage()
            );
        }
        return $result;
    }

    private function run(
        string $lockName,
        int $budgetSeconds,
        callable $claimBatch,
        callable $processItem,
        ?callable $preflight,
        ?callable $onFailure
    ): RunSummary {
        $start = microtime(true);
        $claimed = $processed = $failed = 0;
        $summary = static function (string $by) use (&$claimed, &$processed, &$failed, $start): RunSummary {
            return new RunSummary($claimed, $processed, $failed, $by, microtime(true) - $start);
        };
        $expired = static function () use ($start, $budgetSeconds): bool {
            return microtime(true) - $start >= $budgetSeconds;
        };

        if (!$this->lockManager->lock($lockName, 0)) {
            return $summary('lock');
        }
        try {
            while (true) {
                if ($expired()) {
                    return $summary('budget');
                }
                if ($preflight !== null && !$preflight()) {
                    return $summary('preflight');
                }
                $batch = $claimBatch();
                if (!$batch) {
                    return $summary('empty');
                }
                $claimed += count($batch);
                foreach ($batch as $item) {
                    if ($expired()) {
                        return $summary('budget');
                    }
                    try {
                        $processItem($item);
                        $processed++;
                    } catch (\Throwable $e) {
                        $failed++;
                        if ($onFailure !== null) {
                            $onFailure($item, $e);
                        }
                    }
                }
            }
        } finally {
            $this->lockManager->unlock($lockName);
        }
    }
}
