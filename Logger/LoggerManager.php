<?php
/**
 * SMCstylus_MainCore – LoggerManager.
 *
 * Centralized logger factory for all SMCstylus modules.
 *
 * Features:
 *  • One logger per channel, cached and reused
 *  • File pattern: var/log/smcstylus_{channel}.log
 *  • Safe channel sanitization (a-z0-9_-)
 *  • Adds helpful processors:
 *      - PsrLogMessageProcessor (supports {placeholders})
 *      - IntrospectionProcessor (file:line/class for WARNING+)
 *      - Admin user id (if available)
 *  • Sensible defaults (level = INFO)
 *
 * Usage:
 *  $logger = $loggerManager->get('syncstoreimages'); // var/log/smcstylus_syncstoreimages.log
 *  $logger->info('Sync start', ['productId' => 123]);
 *
 *  // Per-module helper:
 *  $logger = $loggerManager->getForModule('SMCstylus_SyncStoreImages');
 *
 *  • Paths resolved via DirectoryList (no user-controlled parts)
 *  • Channel sanitized to avoid unexpected file names
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Logger;

use Magento\Backend\Model\Auth\Session as AdminSession;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\State as AppState;
use Magento\Framework\Filesystem\Driver\File as FileDriver;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Monolog\Processor\IntrospectionProcessor;
use Monolog\Processor\PsrLogMessageProcessor;
use SMCstylus\MainCore\Model\Ai\Settings as AiSettings;

class LoggerManager
{
    /** Minimum log level for developer mode. */
    private const DEVELOPER_LEVEL = Logger::DEBUG;

    /** Minimum log level for default mode. */
    private const DEFAULT_LEVEL = Logger::INFO;

    /** Production: warnings and errors only, so faults on a live store are never lost. */
    private const PRODUCTION_LEVEL = Logger::WARNING;

    /** Size at which the AI log is rotated. */
    private const AI_LOG_MAX_BYTES = 5 * 1024 * 1024;

    /** File name prefix used for all SMCstylus logs. */
    private const FILE_PREFIX = 'smcstylus_';

    /** Distinct keys remembered per channel by once(). */
    private const ONCE_KEYS_MAX = 50;

    /** @var array<string,Logger> Channel cache */
    private array $channels = [];

    /** Handler of the AI logger, kept so its level can follow the setting on every getAiLogger() call. */
    private ?SizeRotatingHandler $aiHandler = null;

    /** @var array<string,array<string,true>> Keys already logged by once(), per channel */
    private array $onceKeys = [];

    public function __construct(
        private readonly DirectoryList $dirList,
        private readonly FileDriver $file,
        private readonly AppState $appState,
        private readonly ?AdminSession $adminSession = null,
        private readonly ?AiSettings $aiSettings = null
    ) {
    }

    /**
     * Get (or create) a logger for a logical channel.
     *
     * Channel is sanitized to `[a-z0-9_-]` and lowercased.
     * The backing file will be: var/log/smcstylus_{channel}.log
     *
     * Log behavior by Magento mode:
     *  - developer → DEBUG (all messages written to file)
     *  - production → WARNING (warnings and errors only)
     *  - default → INFO (info and above written to file)
     */
    public function get(string $channel, ?int $level = null): Logger
    {
        $safe = $this->sanitizeChannel($channel);
        if (isset($this->channels[$safe])) {
            return $this->channels[$safe];
        }

        $logger = $this->newLogger($safe);

        // The file is opened only when a record reaches the handler's level.
        $path = $this->getLogPath($safe);
        $this->ensureLogDir(\dirname($path));
        $logger->pushHandler(new StreamHandler($path, $level ?? $this->getLevelForMode(), true));

        // Cache and return
        return $this->channels[$safe] = $logger;
    }

    /** Logger with the shared processors and no handler. */
    private function newLogger(string $safe): Logger
    {
        $logger = new Logger('smc_' . $safe);

        // Processors: placeholder interpolation + caller info for warnings+
        $logger->pushProcessor(new PsrLogMessageProcessor());
        $logger->pushProcessor(new IntrospectionProcessor(Logger::WARNING));

        /**
         * Admin context processor compatibil:
         *  - Monolog v3 → \Monolog\LogRecord (immutabil, returnăm LogRecord nou cu ->with())
         *  - Monolog v1/v2 → array (returnăm array-ul modificat)
         */
        $logger->pushProcessor(function ($record) {
            try {
                $extra = [];
                if ($this->adminSession && $this->adminSession->getUser()) {
                    $extra['admin_user_id'] = (int)$this->adminSession->getUser()->getId();
                    $extra['admin_username'] = (string)$this->adminSession->getUser()->getUserName();
                }

                // Monolog v3: LogRecord
                if ($record instanceof \Monolog\LogRecord) {
                    return $record->with(extra: \array_merge($record->extra, $extra));
                }

                // Monolog v1/v2: array
                if (\is_array($record)) {
                    if (!isset($record['extra']) || !\is_array($record['extra'])) {
                        $record['extra'] = [];
                    }
                    $record['extra'] = \array_merge($record['extra'], $extra);
                    return $record;
                }
            } catch (\Throwable) {
                // never break logging
            }
            return $record;
        });

        return $logger;
    }

    /**
     * Logger of the AI connectors: var/log/smcstylus_main_core_ai.log, rotated at 5 MB.
     *
     * Errors (warning) are always written; successful calls (info) only while the setting
     * "Log all AI calls" is on, also in production mode. The level is re-read on every call,
     * so the cached logger never keeps a stale level within one process.
     */
    public function getAiLogger(): Logger
    {
        $level = $this->aiSettings && $this->aiSettings->logAllCalls() ? Logger::INFO : Logger::WARNING;
        if (!isset($this->channels['main_core_ai'])) {
            $logger = $this->newLogger('main_core_ai');
            $path = $this->getLogPath('main_core_ai');
            $this->ensureLogDir(\dirname($path));
            $this->aiHandler = new SizeRotatingHandler($path, self::AI_LOG_MAX_BYTES, $level);
            $logger->pushHandler($this->aiHandler);
            $this->channels['main_core_ai'] = $logger;
        }
        $this->aiHandler?->setLevel($level);
        return $this->channels['main_core_ai'];
    }

    /**
     * Log a message once per key and process, so a loop over many bad records cannot flood a log.
     *
     * At most ONCE_KEYS_MAX distinct keys per channel are remembered; beyond that nothing more is logged.
     *
     * @param string $channel Channel, sanitized like get()
     * @param string $level PSR-3 level name (e.g. "warning")
     * @param string $key Dedupe key, e.g. the path or record id
     * @return bool True when the message was passed to the logger
     */
    public function once(string $channel, string $level, string $key, string $message, array $context = []): bool
    {
        $safe = $this->sanitizeChannel($channel);
        if (isset($this->onceKeys[$safe][$key]) || \count($this->onceKeys[$safe] ?? []) >= self::ONCE_KEYS_MAX) {
            return false;
        }
        $this->onceKeys[$safe][$key] = true;
        $this->get($safe)->log($level, $message, $context);
        return true;
    }

    /**
     * Get the current Magento application mode.
     * Returns null if the mode cannot be determined.
     */
    private function getMode(): ?string
    {
        try {
            return $this->appState->getMode();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Determine the minimum log level based on the current Magento application mode.
     *
     * - developer:  DEBUG  – everything is logged (useful for development)
     * - default:    INFO   – info and above (balanced)
     * - production: WARNING – warnings and errors only
     */
    private function getLevelForMode(): int
    {
        $mode = $this->getMode();

        return match ($mode) {
            AppState::MODE_DEVELOPER => self::DEVELOPER_LEVEL,
            AppState::MODE_PRODUCTION => self::PRODUCTION_LEVEL,
            default => self::DEFAULT_LEVEL,
        };
    }

    /**
     * Convenience: derive channel from module name.
     *  "SMCstylus_SyncStoreImages" → "syncstoreimages"
     */
    public function getForModule(string $moduleName, ?int $level = null): Logger
    {
        $suffix = \strtolower((string)\preg_replace('/^SMCstylus_/', '', $moduleName));
        return $this->get($suffix !== '' ? $suffix : 'maincore', $level);
    }

    /** Return absolute filesystem path for a channel's log file. */
    public function getLogPath(string $sanitizedChannel): string
    {
        $var = \rtrim($this->dirList->getPath(DirectoryList::VAR_DIR), DIRECTORY_SEPARATOR);
        return $var . DIRECTORY_SEPARATOR . 'log' . DIRECTORY_SEPARATOR
            . self::FILE_PREFIX . $sanitizedChannel . '.log';
    }

    /** Ensure log directory exists and is writable. */
    private function ensureLogDir(string $dir): void
    {
        if (!$this->file->isExists($dir)) {
            $this->file->createDirectory($dir, 0775);
        }
    }

    /**
     * Convert channel to a safe file suffix: lowercase, allow [a-z0-9_-].
     * Replace any other character with "_". Fallback to "maincore".
     */
    private function sanitizeChannel(string $channel): string
    {
        $s = \strtolower($channel);
        $s = \preg_replace('/[^a-z0-9_-]+/', '_', $s) ?? '';
        $s = \trim($s, '_-');
        return $s !== '' ? $s : 'maincore';
    }
}
