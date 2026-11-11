<?php
/**
 * SMCstylus_MainCore – Writes one row per AI call to smcstylus_maincore_ai_call (no prompt, no answer, no keys).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Ai;

use Magento\Framework\App\ResourceConnection;
use SMCstylus\MainCore\Logger\LoggerManager;

class CallRecorder
{
    private const ERROR_MAX = 500;

    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly LoggerManager $logger
    ) {
    }

    /** Never throws: a failed insert must not turn a good AI answer into an error. */
    public function record(
        string $caller,
        string $provider,
        string $model,
        ?int $in,
        ?int $out,
        int $ms,
        string $status,
        ?string $error
    ): void {
        try {
            $this->resource->getConnection()->insert($this->resource->getTableName('smcstylus_maincore_ai_call'), [
                'caller' => mb_substr($caller, 0, 64),
                'provider' => mb_substr($provider, 0, 32),
                'model' => mb_substr($model, 0, 191),
                'tokens_in' => $in,
                'tokens_out' => $out,
                'duration_ms' => max(0, $ms),
                'status' => mb_substr($status, 0, 32),
                'error' => $error === null ? null : mb_substr(mb_scrub($error, 'UTF-8'), 0, self::ERROR_MAX),
            ]);
        } catch (\Throwable $e) {
            $this->logger->getAiLogger()->warning('AI call could not be recorded: ' . get_class($e));
        }
        // File log: metadata only, never the error text (it can echo provider or prompt text; the DB row keeps it).
        try {
            $this->logger->getAiLogger()->log($status === 'ok' ? 'info' : 'warning', 'AI call', [
                'caller' => $caller, 'provider' => $provider, 'model' => $model,
                'tokens_in' => $in, 'tokens_out' => $out, 'duration_ms' => $ms, 'status' => $status,
            ]);
        } catch (\Throwable) {
            // never break the caller
        }
    }
}
