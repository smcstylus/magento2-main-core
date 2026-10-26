<?php
/**
 * SMCstylus_MainCore – PSR Logger Adapter.
 *
 * Thin wrapper exposing the default “maincore” logger channel
 * from LoggerManager as a PSR-3 compatible logger.
 *
 * Purpose:
 *  • Allows modules (e.g. NativeCsvUpdateFix) to inject
 *    `SMCstylus\MainCore\Logger\Logger` or `Psr\Log\LoggerInterface`
 *  • Reuses the unified factory and processors from LoggerManager
 *  • Writes to: var/log/smcstylus_maincore.log
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Logger;

use Monolog\Logger as MonologLogger;
use Psr\Log\LoggerInterface;

class Logger implements LoggerInterface
{
    /** @var MonologLogger */
    private MonologLogger $logger;

    public function __construct(private readonly LoggerManager $loggerManager)
    {
        // Retrieve the default channel (maincore)
        $this->logger = $this->loggerManager->get('maincore');
    }

    /** Proxy PSR-3 methods to Monolog logger instance */
    public function emergency($message, array $context = []): void   { $this->logger->emergency($message, $context); }
    public function alert($message, array $context = []): void        { $this->logger->alert($message, $context); }
    public function critical($message, array $context = []): void     { $this->logger->critical($message, $context); }
    public function error($message, array $context = []): void        { $this->logger->error($message, $context); }
    public function warning($message, array $context = []): void      { $this->logger->warning($message, $context); }
    public function notice($message, array $context = []): void       { $this->logger->notice($message, $context); }
    public function info($message, array $context = []): void         { $this->logger->info($message, $context); }
    public function debug($message, array $context = []): void        { $this->logger->debug($message, $context); }

    /**
     * Generic log method (PSR compatibility)
     *
     * @param mixed $level
     * @param string|\Stringable $message
     * @param array $context
     */
    public function log($level, $message, array $context = []): void
    {
        $this->logger->log($level, (string)$message, $context);
    }
}
