<?php
/**
 * SMCstylus_MainCore – Daily cleanup of the AI call table and AI log files (older than 90 days).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Cron;

use Magento\Framework\App\ResourceConnection;
use SMCstylus\MainCore\Logger\LoggerManager;

class AiLogCleanup
{
    private const DAYS = 90;

    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly LoggerManager $logger
    ) {
    }

    public function execute(): void
    {
        try {
            $this->resource->getConnection()->delete(
                $this->resource->getTableName('smcstylus_maincore_ai_call'),
                'created_at < DATE_SUB(NOW(), INTERVAL ' . self::DAYS . ' DAY)'
            );
        } catch (\Throwable $e) {
            $this->logger->get('maincore')->warning('AI call table cleanup failed: ' . mb_substr($e->getMessage(), 0, 200));
        }

        // Only the AI log and its rotated files; every other log file is left alone.
        $dir = dirname($this->logger->getLogPath('main_core_ai'));
        $limit = time() - self::DAYS * 86400;
        foreach (glob($dir . '/smcstylus_main_core_ai*.log') ?: [] as $file) {
            if (is_file($file) && filemtime($file) < $limit) {
                @unlink($file);
            }
        }
    }
}
