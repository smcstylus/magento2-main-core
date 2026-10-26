<?php
/**
 * SMCstylus_MainCore
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Store\Model\ScopeInterface;

/**
 * Configuration Helper - Centralized config access for all modules
 * Provides clean API for accessing module configuration with proper typing
 *
 * Usage:
 *   $configHelper = $this->configHelper;
 *   $value = $configHelper->get('general/enabled', 1);  // Get from store 1
 *   $value = $configHelper->get('general/enabled');      // Get from current store
 *   $group = $configHelper->getGroup('general');         // Get entire group
 */
class ConfigHelper extends AbstractHelper
{
    /**
     * Get configuration value with proper scope handling
     *
     * @param string $path Nested path (e.g., 'general/enabled', 'display/layout')
     * @param int|null $storeId If null, uses current store context
     * @return mixed Config value or null if not found
     */
    public function get(string $path, ?int $storeId = null): mixed
    {
        $moduleName = $this->getModuleName();
        $fullPath = $moduleName . '/' . $path;

        return $this->scopeConfig->getValue(
            $fullPath,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Get boolean configuration value
     *
     * @param string $path
     * @param int|null $storeId
     * @return bool
     */
    public function getBoolean(string $path, ?int $storeId = null): bool
    {
        return (bool)$this->get($path, $storeId);
    }

    /**
     * Get integer configuration value
     *
     * @param string $path
     * @param int|null $storeId
     * @return int
     */
    public function getInt(string $path, ?int $storeId = null): int
    {
        return (int)$this->get($path, $storeId);
    }

    /**
     * Get string configuration value
     *
     * @param string $path
     * @param int|null $storeId
     * @return string
     */
    public function getString(string $path, ?int $storeId = null): string
    {
        return (string)($this->get($path, $storeId) ?? '');
    }

    /**
     * Get entire configuration group
     *
     * @param string $groupPath e.g., 'general', 'display', 'sidebar'
     * @param int|null $storeId
     * @return array
     */
    public function getGroup(string $groupPath, ?int $storeId = null): array
    {
        $moduleName = $this->getModuleName();
        $fullPath = $moduleName . '/' . $groupPath;

        $value = $this->scopeConfig->getValue(
            $fullPath,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return is_array($value) ? $value : [];
    }

    /**
     * Check if a configuration value is enabled (truthy check)
     *
     * @param string $path
     * @param int|null $storeId
     * @return bool
     */
    public function isEnabled(string $path, ?int $storeId = null): bool
    {
        $value = $this->get($path, $storeId);

        return !empty($value) && $value !== '0';
    }

    /**
     * Get the module name derived from the module context
     * Subclasses can override to provide specific module name
     *
     * @return string Module name path (e.g., 'blog', 'nativecsv_updatefix')
     */
    protected function getModuleName(): string
    {
        // Extract module name from class namespace
        // SMCstylus\Blog\SomeClass -> 'blog'
        $classNamespace = explode('\\', static::class);
        if (count($classNamespace) >= 2) {
            return strtolower($classNamespace[1]);
        }

        // Fallback - shouldn't happen in normal use
        return 'smcstylus';
    }
}
