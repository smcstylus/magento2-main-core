<?php
/**
 * SMCstylus_MainCore – Modules Listing Block.
 *
 * Provides data for the "SMCstylus Modules" admin page:
 *  • Lists installed SMCstylus modules (name + version + enabled)
 *  • Fetches "available" modules from remote JSON (fallback local)
 *  • Exposes platform metadata (Magento version, PHP)
 *
 *  • The view is gated by ACL: SMCstylus_MainCore::modules
 *  • Read-only; no state changes
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Block\Adminhtml;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Model\Menu;
use Magento\Backend\Model\Menu\Config as MenuConfig;
use Magento\Framework\App\ProductMetadataInterface;
use Magento\Framework\Module\FullModuleList;
use Magento\Framework\Module\ModuleListInterface;
use SMCstylus\MainCore\Helper\ModuleMeta;
use SMCstylus\MainCore\Model\PluginFeed;
use SMCstylus\MainCore\Logger\LoggerManager;

class Modules extends Template
{
    /** @var ModuleListInterface */
    private ModuleListInterface $moduleList;

    /** @var FullModuleList modules declared on disk, enabled or not */
    private FullModuleList $fullModuleList;

    /** @var ProductMetadataInterface */
    private ProductMetadataInterface $productMetadata;

    /** @var ModuleMeta */
    private ModuleMeta $moduleMeta;

    /** @var PluginFeed */
    private PluginFeed $pluginFeed;

    /** @var \Monolog\Logger */
    private \Monolog\Logger $log;

    private MenuConfig $menuConfig;

    /** @var array<string,array<string,string>>|null module => [help|about|settings => url] */
    private ?array $adminLinks = null;

    /**
     * Constructor: wire dependencies used to gather module & platform info.
     *
     * @param Context                   $context
     * @param ModuleListInterface       $moduleList
     * @param ProductMetadataInterface  $productMetadata
     * @param ModuleMeta                $moduleMeta
     * @param PluginFeed                $pluginFeed
     * @param LoggerManager             $loggerManager
     * @param array                     $data
     */
    public function __construct(
        Context $context,
        ModuleListInterface $moduleList,
        ProductMetadataInterface $productMetadata,
        ModuleMeta $moduleMeta,
        PluginFeed $pluginFeed,
        LoggerManager $loggerManager,
        FullModuleList $fullModuleList,
        MenuConfig $menuConfig,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->menuConfig = $menuConfig;
        $this->fullModuleList = $fullModuleList;

        // Store collaborators for later use in template.
        $this->moduleList      = $moduleList;
        $this->productMetadata = $productMetadata;
        $this->moduleMeta      = $moduleMeta;
        $this->pluginFeed      = $pluginFeed;

        // Use centralized logger channel for MainCore.
        $this->log = $loggerManager->get('maincore');
    }

    /**
     * Return Magento platform/version metadata for footer badges.
     *
     * @return array{
     *   magento:string,
     *   edition:string,
     *   php:string
     * }
     */
    public function getPlatformMeta(): array
    {
        // Collect Magento and PHP versions for display.
        return [
            'magento' => $this->productMetadata->getVersion(), // e.g. "2.4.6-p3"
            'edition' => $this->productMetadata->getEdition(), // e.g. "Community" / "Enterprise"
            'php'     => PHP_VERSION,
        ];
    }

    /**
     * Enumerate installed SMCstylus modules from module list.
     * Filters by vendor prefix "SMCstylus_" and enriches with version/enabled.
     *
     * @return array<int, array{
     *   name:string,
     *   version:string,
     *   enabled:bool,
     *   composer?:string,
     *   icon_class:string
     * }>
     */
    public function getInstalledModules(): array
    {
        $results = [];

        // Every SMCstylus module declared on this installation, including the
        // ones switched off: the dashboard shows those as disabled rather than
        // pretending they are not there.
        $all = $this->fullModuleList->getAll();

        foreach ($all as $name => $meta) {
            // Filter-in only the vendor namespace we manage.
            if (strpos($name, 'SMCstylus_') !== 0) {
                continue;
            }

            // Consolidated metadata (safe access)
			$info     = $this->moduleMeta->getModuleInfo($name);
			$version  = (string)($info['version_effective']
				?? $info['version_composer']
				?? $info['version_modulexml']
				?? ($meta['setup_version'] ?? '')
				?? '');
			$enabled  = (bool)($info['enabled'] ?? false);
			$composer = (string)($this->moduleMeta->getComposerPackageName($name) ?? '');
			// NEW: read composer.json meta for description + license + url + compat + release
			$cmeta        = $this->moduleMeta->getComposerMeta($name);
			$description  = (string)($cmeta['description']  ?? '');
			$license      = (string)($cmeta['license']      ?? '');
			$url          = (string)($cmeta['url']          ?? ''); // deja calculat în getComposerMeta()
			$releaseDate  = (string)($cmeta['release_date'] ?? '');
			$compatMage   = isset($cmeta['magento']) && is_array($cmeta['magento']) ? $cmeta['magento'] : null;
			$compatPhp    = isset($cmeta['php'])     && is_array($cmeta['php'])     ? $cmeta['php']     : null;
			// extra.smcstylus.icon_class: same rule as the registry's assets.icon_class, dropped when invalid
			$icon         = trim((string)($cmeta['icon_class'] ?? ''));
			if (preg_match(PluginFeed::ICON_CLASS_PATTERN, $icon) !== 1) {
				if ($icon !== '') {
					$this->log->warning('Modules: invalid composer icon_class dropped', ['module' => $name]);
				}
				$icon = '';
			}
			$requires     = isset($cmeta['requires'])&& is_array($cmeta['requires'])? $cmeta['requires']: null;

			$results[] = [
				'module'       => $name,
				'title'        => $this->moduleMeta->humanTitle($name),
				'version'      => $version,
				'release_date' => $releaseDate,
				'description'  => $description,
				'url'          => $url,
				'license'      => $license,
				'magento'      => $compatMage,
				'php'          => $compatPhp,
				'requires'     => $requires,
				'enabled'      => $enabled,
				'composer'     => $composer,
				'icon_class'   => $icon,
			];
		}

        // Sort alphabetically by module name for stable UI.
		usort($results, static function (array $a, array $b): int {
			return strcmp($a['module'], $b['module']);
		});

        return $results;
    }

    /**
     * Retrieve remote-first list of available SMCstylus modules.
     * Fallback to local etc/smcstylus_plugins.json if remote is down.
     *
     * @return array<int, array{
     *   name:string,
     *   version?:string,
     *   url?:string,
     *   description?:string
     * }>
     */
    public function getAvailableModules(): array
    {
        try {
            // The Refresh button (?refresh=1) bypasses the 15-minute cache and downloads the registry again.
            $data = $this->pluginFeed->getAvailablePlugins((bool)$this->getRequest()->getParam('refresh'));
            // Ensure array-of-arrays shape for template robustness.
            return is_array($data) ? array_values(array_filter($data, 'is_array')) : [];
        } catch (\Throwable $e) {
            // Log and return empty list to keep page functional.
            $this->log->error('PluginFeed getPlugins failed', ['exception' => $e]);
            return [];
        }
    }

    /**
     * Convenience: is a given module installed?
     *
     * @param string $moduleName Fully qualified, e.g. "SMCstylus_SyncStoreImages"
     * @return bool
     */
    public function isInstalled(string $moduleName): bool
    {
        return $this->moduleMeta->isEnabled($moduleName)
            || $this->moduleMeta->getSetupVersion($moduleName) !== null;
    }

    /**
     * Resolve a translated label safely for templates.
     * (Wrapper in case we add extra escaping/formatting later.)
     *
     * @param string $text
     * @return string
     */
    /**
     * The module's Help, About and Settings pages, from its admin menu
     * entries the current role may open.
     *
     * @return array<string,string> help|about|settings => url
     */
    public function getAdminLinks(string $moduleName): array
    {
        if ($this->adminLinks === null) {
            $this->adminLinks = [];
            try {
                $this->collectAdminLinks($this->menuConfig->getMenu());
            } catch (\Throwable $e) {
                $this->log->warning('Module admin links unavailable', ['error' => $e->getMessage()]);
            }
        }

        return $this->adminLinks[$moduleName] ?? [];
    }

    private function collectAdminLinks(Menu $menu): void
    {
        foreach ($menu as $item) {
            $id = (string)$item->getId();
            $action = (string)$item->getAction();
            if (str_starts_with($id, 'SMCstylus_') && $action !== '' && $item->isAllowed() && !$item->isDisabled()) {
                $module = strstr($id, '::', true) ?: $id;
                $kind = match (true) {
                    str_starts_with($action, 'adminhtml/system_config/edit/section/') => 'settings',
                    str_ends_with($action, '/help/index') => 'help',
                    str_ends_with($action, '/about/index') => 'about',
                    default => null,
                };
                if ($kind !== null && !isset($this->adminLinks[$module][$kind])) {
                    // Item::getUrl() leaves a secret-key placeholder only the menu block fills in.
                    $this->adminLinks[$module][$kind] = $this->getUrl($action);
                }
            }
            if ($item->hasChildren()) {
                $this->collectAdminLinks($item->getChildren());
            }
        }
    }

    public function t(string $text): string
    {
        // Magento translation function returns a Phrase; cast to string for HTML escape in PHTML.
        return (string)__($text);
    }
}
