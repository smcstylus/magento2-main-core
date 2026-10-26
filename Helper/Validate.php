<?php
/**
 * SMCstylus_MainCore – Helper: cross-module config path lookup.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Helper;

/**
 * Reads a store-config value stored under a *different* SMCstylus module's
 * own config tree, by discovering that module's Helper\Data::CONFIG_MODULE_PATH
 * at runtime (module names are only known as strings at call time, so this
 * cannot be constructor-injected).
 */
class Validate extends AbstractData
{
    /**
     * Per-module config path, resolved once and cached; null when the
     * module has no discoverable Helper\Data.
     *
     * @var array<string, string|null>
     */
    private array $moduleConfigPaths = [];

    /**
     * @param string $moduleName Fully qualified module name, e.g. "SMCstylus_Blog"
     * @param string $field Config field under "<module path>/module/<field>"
     * @return mixed
     */
    public function getModuleData(string $moduleName, string $field = '')
    {
        $basePath = $this->resolveModuleConfigPath($moduleName);
        if ($basePath === null) {
            return null;
        }

        $suffix = $field !== '' ? '/' . $field : '';

        return $this->getConfigValue($basePath . '/module' . $suffix);
    }

    /**
     * Resolve and cache the CONFIG_MODULE_PATH declared by another module's
     * own Helper\Data class.
     *
     * @param string $moduleName
     * @return string|null
     */
    private function resolveModuleConfigPath(string $moduleName): ?string
    {
        if (array_key_exists($moduleName, $this->moduleConfigPaths)) {
            return $this->moduleConfigPaths[$moduleName];
        }

        $helperClass = str_replace('_', '\\', $moduleName) . '\\Helper\\Data';
        $path = null;

        if (class_exists($helperClass)) {
            $helper = $this->objectManager->get($helperClass);
            if ($helper instanceof AbstractData) {
                $path = $helper::CONFIG_MODULE_PATH;
            }
        }

        return $this->moduleConfigPaths[$moduleName] = $path;
    }
}
