<?php
/**
 * SMCstylus_MainCore – Helper: shared configuration and store access.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Helper;

use Magento\Backend\App\ConfigInterface as BackendConfigInterface;
use Magento\Framework\App\Area;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\App\ProductMetadataInterface;
use Magento\Framework\App\State;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Module\Dir;
use Magento\Framework\Module\ModuleListInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Base configuration/store helper shared by every SMCstylus module helper.
 *
 * Subclasses override CONFIG_MODULE_PATH and inherit config/store/serialize
 * helpers; the first three constructor parameters must stay positional
 * since existing subclasses forward them by position.
 */
class AbstractData extends AbstractHelper
{
    /** Config path segment for this module; subclasses override. */
    const CONFIG_MODULE_PATH = 'smcstylus';

    /** @var array Ad-hoc key/value bag for getData()/setData(). */
    protected array $_data = [];

    /** @var SerializerInterface JSON (de)serializer for serialize()/unserialize(). */
    private SerializerInterface $serializer;

    /**
     * @param State|null $appState resolves the current area for getConfigValue()
     * @param BackendConfigInterface|null $backendConfig used for admin-area reads
     * @param ProductMetadataInterface|null $productMetadata used by versionCompare()
     * @param SerializerInterface|null $serializer defaults to a plain JSON serializer
     * @param ModuleListInterface|null $moduleList used by getModuleVersion()
     * @param Dir|null $moduleDirReader used by getModuleDir()
     */
    public function __construct(
        Context $context,
        protected ObjectManagerInterface $objectManager,
        protected StoreManagerInterface $storeManager,
        private readonly ?State $appState = null,
        private readonly ?BackendConfigInterface $backendConfig = null,
        private readonly ?ProductMetadataInterface $productMetadata = null,
        ?SerializerInterface $serializer = null,
        private readonly ?ModuleListInterface $moduleList = null,
        private readonly ?Dir $moduleDirReader = null
    ) {
        $this->serializer = $serializer ?? new Json();

        parent::__construct($context);
    }

    /**
     * Whether the module is enabled in store configuration.
     */
    public function isEnabled($storeId = null): bool
    {
        return (bool) $this->getConfigGeneral('enabled', $storeId);
    }

    /**
     * Read a value under "<CONFIG_MODULE_PATH>/general[/$code]".
     *
     * @return mixed
     */
    public function getConfigGeneral($code = '', $storeId = null)
    {
        $suffix = $code !== '' ? '/' . $code : '';

        return $this->getConfigValue(static::CONFIG_MODULE_PATH . '/general' . $suffix, $storeId);
    }

    /**
     * Read a value under "<CONFIG_MODULE_PATH>[/$field]".
     *
     * @return mixed
     */
    public function getModuleConfig($field = '', $storeId = null)
    {
        $suffix = $field !== '' ? '/' . $field : '';

        return $this->getConfigValue(static::CONFIG_MODULE_PATH . $suffix, $storeId);
    }

    /**
     * Alias of getModuleConfig().
     *
     * @return mixed
     */
    public function getConfig($field, $storeId = null)
    {
        return $this->getModuleConfig($field, $storeId);
    }

    /**
     * Read a raw config value. When no scope is given and the current
     * request runs in the admin area, reads through the backend config
     * (current-store-aware); otherwise reads through the regular scope config.
     *
     * @return mixed
     */
    public function getConfigValue($field, $scopeValue = null, $scopeType = ScopeInterface::SCOPE_STORE)
    {
        if ($scopeValue === null && $this->backendConfig !== null && $this->isAdminArea()) {
            return $this->backendConfig->getValue($field);
        }

        return $this->scopeConfig->getValue($field, $scopeType, $scopeValue);
    }

    /**
     * Whether the current request area is "admin" or "adminhtml".
     */
    private function isAdminArea(): bool
    {
        if ($this->appState === null) {
            return false;
        }

        try {
            $area = $this->appState->getAreaCode();
        } catch (LocalizedException) {
            // Area not resolved yet (e.g. early bootstrap) – treat as non-admin.
            return false;
        }

        return $area === Area::AREA_ADMINHTML || $area === Area::AREA_ADMIN;
    }

    /**
     * @return mixed
     */
    public function getData($name)
    {
        return $this->_data[$name] ?? null;
    }

    public function setData($name, $value): static
    {
        $this->_data[$name] = $value;

        return $this;
    }

    /**
     * Current request URL.
     */
    public function getCurrentUrl(): string
    {
        return $this->_urlBuilder->getCurrentUrl();
    }

    /**
     * Compare the running Magento version against $ver.
     */
    public function versionCompare($ver, $operator = '>='): bool
    {
        $productMetadata = $this->productMetadata
            ?? throw new \LogicException(static::class . '::versionCompare() needs ProductMetadataInterface injected.');

        return version_compare($productMetadata->getVersion(), $ver, $operator);
    }

    /**
     * Serialize $data to a JSON string.
     */
    public function serialize($data): string
    {
        return $this->serializer->serialize($data);
    }

    /**
     * Unserialize a JSON string; malformed input yields [] instead of throwing.
     *
     * @return mixed
     */
    public function unserialize($string)
    {
        try {
            return $this->serializer->unserialize($string);
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Encode $valueToEncode as JSON; '{}' on failure. Static: called statically by subclasses.
     */
    public static function jsonEncode($valueToEncode): string
    {
        $encoded = json_encode($valueToEncode);

        return $encoded === false ? '{}' : $encoded;
    }

    /**
     * Decode a JSON string; [] on failure. Static: called statically by subclasses.
     *
     * @return mixed
     */
    public static function jsonDecode($encodedValue)
    {
        if (!is_string($encodedValue)) {
            return [];
        }

        $decoded = json_decode($encodedValue, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : [];
    }

    /**
     * @return int|string|null
     * @throws NoSuchEntityException
     */
    public function getStoreId($storeId = null)
    {
        return $this->storeManager->getStore($storeId)->getId();
    }

    /**
     * @throws NoSuchEntityException
     */
    public function getBaseMediaUrl($storeId = null): string
    {
        return $this->storeManager->getStore($storeId)->getBaseUrl(UrlInterface::URL_TYPE_MEDIA);
    }

    /**
     * @throws NoSuchEntityException
     */
    public function getMediaUrl($path, $storeId = null): string
    {
        return $this->getBaseMediaUrl($storeId) . $path;
    }

    /**
     * @return mixed
     * @throws NoSuchEntityException
     */
    public function getStoreName($storeId = null)
    {
        return $this->storeManager->getStore($storeId)->getName();
    }

    /**
     * Installed setup_version of $module, or null if unknown.
     */
    public function getModuleVersion($module = 'SMCstylus_MainCore'): ?string
    {
        return $this->moduleList?->getOne($module)['setup_version'] ?? null;
    }

    /**
     * Filesystem directory for $path within this module.
     */
    public function getModuleDir($path): string
    {
        $reader = $this->moduleDirReader
            ?? throw new \LogicException(static::class . '::getModuleDir() needs Magento\Framework\Module\Dir injected.');

        return $reader->getDir($path);
    }
}
