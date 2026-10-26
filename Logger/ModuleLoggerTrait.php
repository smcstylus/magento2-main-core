<?php
/**
 * SMCstylus_MainCore – ModuleLoggerTrait.
 *
 *  Provides per-module logging helpers that automatically write
 *  to a dedicated log file based on the caller module name.
 *
 *  How it works:
 *   • Detects the module name from the PHP namespace of the class
 *     using this trait (e.g. "SMCstylus\ProductFilters\..." becomes
 *     "SMCstylus_ProductFilters").
 *   • Uses LoggerManager->getForModule($module) which writes to:
 *       var/log/smcstylus_{module-lower}.log
 *     e.g. var/log/smcstylus_productfilters.log
 *
 *  Requirements:
 *   • The consuming class MUST have a property named $loggerManager
 *     of type SMCstylus\MainCore\Logger\LoggerManager injected via DI.
 *
 *  Example (constructor property promotion):
 *   public function __construct(
 *       private readonly LoggerManager $loggerManager,
 *       ... other deps ...
 *   ) {}
 *
 *  Usage:
 *   $this->logInfo('Started action', ['id' => 123]);
 *   $this->logError('Failed', ['error' => $e->getMessage()]);
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Logger;

use Throwable;

trait ModuleLoggerTrait
{
    /**
     * Returns the SMCstylus module name derived from the class namespace.
     * Example: "SMCstylus\ProductFilters\Controller\Adminhtml\X\Y"
     *          → "SMCstylus_ProductFilters"
     */
    private function getModuleNameFromClass(): string
    {
        $fqcn = static::class;

        // Take the namespace part before "\Controller" (or the whole FQCN if not present)
        $beforeController = explode('\\Controller', $fqcn, 2)[0];

        // Keep only the vendor + module segments: "SMCstylus\ProductFilters"
        $parts = explode('\\', $beforeController);
        $vendor = $parts[0] ?? 'SMCstylus';
        $module = $parts[1] ?? 'MainCore';

        // Convert to Magento module name "SMCstylus_ProductFilters"
        return sprintf('%s_%s', $vendor, $module);
    }

    /**
     * Obtain the per-module Monolog logger from LoggerManager.
     */
    private function moduleLogger()
    {
        /** @var LoggerManager $loggerManager */
        $loggerManager = $this->loggerManager;
        return $loggerManager->getForModule($this->getModuleNameFromClass());
    }

    // === SECTION: Convenience helpers ===================================

    /** Log at INFO level with consistent context structure. */
    protected function logInfo(string $message, array $context = []): void
    {
        $this->moduleLogger()->info($message, $this->enrich($context));
    }

    /** Log at ERROR level with consistent context structure. */
    protected function logError(string $message, array $context = []): void
    {
        $this->moduleLogger()->error($message, $this->enrich($context));
    }

    /** Log at WARNING level. */
    protected function logWarning(string $message, array $context = []): void
    {
        $this->moduleLogger()->warning($message, $this->enrich($context));
    }

    /** Log at DEBUG level (useful in dev). */
    protected function logDebug(string $message, array $context = []): void
    {
        $this->moduleLogger()->debug($message, $this->enrich($context));
    }

    /** Helper to log exceptions uniformly. */
    protected function logException(Throwable $e, string $prefix = 'Exception'): void
    {
        $this->moduleLogger()->error($prefix, [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
        ] + $this->enrich());
    }

    /**
     * Adds minimal, consistent context (safe to extend later).
     * Keep this small to avoid excessive log noise.
     */
    private function enrich(array $context = []): array
    {
        return ['module' => $this->getModuleNameFromClass()] + $context;
    }
}
