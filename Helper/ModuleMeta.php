<?php
/**
 * SMCstylus_MainCore – ModuleMeta.
 *
 * Utility helper to discover SMCstylus modules installed in the
 * current Magento instance and to surface metadata for UI/diagnostics.
 *
 * Provides:
 *  • getInstalledSmcModules() → list of installed SMCstylus_* modules
 *  • getModuleInfo($name)     → rich info (enabled, versions, paths)
 *  • getMagentoPlatformInfo() → Magento/PHP version badges
 *
 * Version sources (best-effort):
 *  1) composer.json "version" (preferred when present)
 *  2) module.xml setup_version (legacy)
 *  3) ModuleListInterface data (setup_version in older Magento)
 *
 * Safety:
 *  • All filesystem paths resolved via ComponentRegistrar
 *  • Exceptions logged and downgraded to defaults for resiliency
 *
 * Logging:
 *  • Channel "maincore": var/log/smcstylus_maincore.log
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Helper;

use Magento\Framework\App\ProductMetadataInterface;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Component\ComponentRegistrarInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Module\Dir;
use Magento\Framework\Module\Dir\Reader as ModuleDirReader;
use Magento\Framework\Module\Manager;
use Magento\Framework\Module\FullModuleList;
use Magento\Framework\Module\ModuleListInterface;
use SMCstylus\MainCore\Logger\LoggerManager;

class ModuleMeta
{
    /** Vendor namespace prefix */
    private const SMC_PREFIX = 'SMCstylus_';

    /** Cache of discovered modules. */
    private ?array $cacheInstalled = null;

    /** @var \Monolog\Logger */
    private $log;

    public function __construct(
        private readonly ModuleListInterface $moduleList,
        private readonly FullModuleList $fullModuleList,
        private readonly Manager $moduleManager,
        private readonly ComponentRegistrarInterface $componentRegistrar,
        private readonly ModuleDirReader $moduleDirReader,
        private readonly ProductMetadataInterface $productMetadata,
        LoggerManager $loggerManager
    ) {
        $this->log = $loggerManager->get('maincore');
    }

    /**
     * Return info for all installed SMCstylus_* modules (including MainCore).
     *
     * @return array<int,array<string,mixed>>
     */
    public function getInstalledSmcModules(): array
    {
        if ($this->cacheInstalled !== null) {
            return $this->cacheInstalled;
        }

        $out = [];
        try {
            // FullModuleList also carries modules that are present on disk but switched
            // off, which is exactly what the dashboard needs to show as disabled.
            $all = $this->fullModuleList->getAll();
            foreach (array_keys($all) as $moduleName) {
                if (!str_starts_with($moduleName, self::SMC_PREFIX)) {
                    continue;
                }
                $out[] = $this->getModuleInfo($moduleName);
            }

            // Deterministic order: MainCore first, then alpha by name
            usort($out, static function (array $a, array $b): int {
                $aIsCore = $a['name'] === 'SMCstylus_MainCore';
                $bIsCore = $b['name'] === 'SMCstylus_MainCore';
                if ($aIsCore && !$bIsCore) return -1;
                if ($bIsCore && !$aIsCore) return 1;
                return strcmp($a['name'], $b['name']);
            });
        } catch (\Throwable $e) {
            $this->log->error('ModuleMeta:getInstalledSmcModules failed', ['error' => $e->getMessage()]);
        }

        return $this->cacheInstalled = $out;
    }

    /**
     * Gather rich metadata for a specific module name.
     */
    public function getModuleInfo(string $moduleName): array
    {
        $enabled = false;
        $path = null;
        $codepool = null;
        $vComposer = null;
        $vModuleXml = null;

        try {
            $enabled = $this->moduleManager->isEnabled($moduleName);
        } catch (\Throwable $e) {
            $this->log->warning('ModuleMeta:isEnabled check failed', [
                'module' => $moduleName, 'error' => $e->getMessage()
            ]);
        }

        // Resolve module path via ComponentRegistrar (vendor or app/code)
        try {
            $path = $this->componentRegistrar->getPath(ComponentRegistrar::MODULE, $moduleName) ?: null;
            if ($path) {
                $codepool  = str_contains($path, DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR) ? 'vendor' : 'code';
                $vComposer = $this->readComposerVersion($path);
            }
        } catch (\Throwable $e) {
            $this->log->warning('ModuleMeta:getPath failed', ['module' => $moduleName, 'error' => $e->getMessage()]);
        }

        // module.xml setup_version (legacy / still present in your modules)
        try {
            $vModuleXml = $this->readModuleXmlVersion($moduleName);
        } catch (\Throwable) {
            // non-fatal
        }

        // Effective version preference: composer > module.xml > null
        $vEffective = $vComposer ?? $vModuleXml;

        return [
            'name'              => $moduleName,
            'enabled'           => $enabled,
            'version_composer'  => $vComposer,
            'version_modulexml' => $vModuleXml,
            'version_effective' => $vEffective,
            'path'              => $path,
            'codepool'          => $codepool,
        ];
    }

    /**
     * Return Magento and PHP platform information for badges.
     *
     * @return array{magento:string,edition:string,php:string}
     */
    public function getMagentoPlatformInfo(): array
    {
        try {
            return [
                'magento' => $this->productMetadata->getVersion(),
                'edition' => $this->productMetadata->getEdition(), // Community/Enterprise
                'php'     => PHP_VERSION,
            ];
        } catch (\Throwable $e) {
            $this->log->warning('ModuleMeta:getMagentoPlatformInfo failed', ['error' => $e->getMessage()]);
            return [
                'magento' => 'unknown',
                'edition' => 'unknown',
                'php'     => PHP_VERSION,
            ];
        }
    }

    /**
     * Public helper: expose setup_version from module.xml.
     */
    public function getSetupVersion(string $moduleName): ?string
    {
        return $this->readModuleXmlVersion($moduleName);
    }

    /**
     * Convenience: true if a SMCstylus module is installed and enabled.
     */
    public function isSmcModuleEnabled(string $moduleName): bool
    {
        if (!str_starts_with($moduleName, self::SMC_PREFIX)) {
            return false;
        }
        try {
            return $this->moduleManager->isEnabled($moduleName);
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Compatibility alias used by some older blocks/controllers:
     *  - accepts any module name (not only SMCstylus_*).
     */
    public function isEnabled(string $moduleName): bool
    {
        try {
            return $this->moduleManager->isEnabled($moduleName);
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Resolve a safe human title from module name.
     *  "SMCstylus_SyncStoreImages" → "Sync Store Images"
     */
    public function humanTitle(string $moduleName): string
    {
        $name = preg_replace('/^' . preg_quote(self::SMC_PREFIX, '/') . '/', '', $moduleName) ?? $moduleName;
        $name = preg_replace('/([a-z])([A-Z])/', '$1 $2', $name) ?? $name;
        return trim($name);
    }

    /**
     * Small safe JSON reader (returns assoc array or null).
     *
     * @param string $file
     * @return array<string,mixed>|null
     */
    private function readJsonFile(string $file): ?array
    {
        if (!is_file($file)) {
            return null;
        }
        try {
            $raw = file_get_contents($file);
            if ($raw === false) {
                return null;
            }

            // Tolerate JSON with comments (naive, best-effort):
            //  - strip /* ... */ (multiline)
            //  - strip // ... (single line)
            $clean = preg_replace('#/\*.*?\*/#s', '', $raw);
            $clean = preg_replace('#(^|\s)//.*$#m', '$1', $clean);

            $json = json_decode($clean, true);
            return is_array($json) ? $json : null;
        } catch (\Throwable $e) {
            $this->log->warning('ModuleMeta:readJsonFile failed', ['path' => $file, 'error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Try to read "version" from composer.json at the given module path.
     */
    private function readComposerVersion(string $modulePath): ?string
    {
        $file = rtrim($modulePath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'composer.json';
        $json = $this->readJsonFile($file);
        if (!$json) {
            return null;
        }
        $v = $json['version'] ?? null;
        return (is_string($v) && $v !== '') ? $v : null;
    }

    /**
     * Read and decode composer.json for a Magento module.
     * Returns array or null if file missing/unreadable/invalid.
     */
    private function readComposerJson(string $moduleName): ?array
    {
        try {
            $path = $this->componentRegistrar->getPath(ComponentRegistrar::MODULE, $moduleName);
            if (!$path) {
                return null;
            }
            $file = rtrim($path, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'composer.json';
            return $this->readJsonFile($file);
        } catch (\Throwable $e) {
            $this->log->warning('ModuleMeta:readComposerJson failed', [
                'module' => $moduleName, 'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Read selected composer.json metadata for a given module.
     *
     * @return array{
     *   name?:string, description?:string, homepage?:string, version?:string,
     *   license?:string, url?:string, release_date?:string, icon_class?:string, menu_group?:string, native_menu?:array<string,mixed>, ai?:bool,
     *   magento?:array<string,mixed>, php?:array<string,mixed>, requires?:array<int,string>,
     *   urls?:array<string,mixed>, keywords?:array<int,string>
     * }
     */
    public function getComposerMeta(string $moduleName): array
    {
        try {
            $path = $this->componentRegistrar->getPath(ComponentRegistrar::MODULE, $moduleName);
            if (!$path) {
                $this->log->info('ModuleMeta:getComposerMeta no path', ['module' => $moduleName]);
                return [];
            }

            $file = rtrim($path, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'composer.json';
            $json = $this->readJsonFile($file);
            if (!$json) {
                $this->log->info('ModuleMeta:getComposerMeta composer.json missing or unreadable', ['path' => $file]);
                return [];
            }

            $out = [];

            foreach (['name','description','homepage','version'] as $k) {
                if (isset($json[$k]) && is_string($json[$k]) && $json[$k] !== '') {
                    $out[$k] = $json[$k];
                }
            }

            // License: string or array -> "A / B"
            if (isset($json['license'])) {
                if (is_string($json['license']) && $json['license'] !== '') {
                    $out['license'] = $json['license'];
                } elseif (is_array($json['license'])) {
                    $flat = array_values(array_filter(array_map(
                        fn($v) => is_string($v) ? trim($v) : '',
                        $json['license']
                    )));
                    if (!empty($flat)) {
                        $out['license'] = implode(' / ', $flat);
                    }
                }
            }

            // URL preference: extra.smcstylus.urls.repository -> support.source -> homepage
            $preferredUrl = '';
            if (!empty($json['extra']['smcstylus']['urls']['repository']) && is_string($json['extra']['smcstylus']['urls']['repository'])) {
                $preferredUrl = $json['extra']['smcstylus']['urls']['repository'];
            } elseif (!empty($json['support']['source']) && is_string($json['support']['source'])) {
                $preferredUrl = $json['support']['source'];
            } elseif (!empty($out['homepage'])) {
                $preferredUrl = $out['homepage'];
            }
            if ($preferredUrl !== '') {
                $out['url'] = $preferredUrl;
            }

            // Optional: extra.smcstylus.* (compat, requires, release_date)
            if (!empty($json['extra']['smcstylus']) && is_array($json['extra']['smcstylus'])) {
                $sx = $json['extra']['smcstylus'];

                if (!empty($sx['magento']) && is_array($sx['magento'])) {
                    $out['magento'] = $sx['magento']; // {min,maxTested,edition[]}
                }
                if (!empty($sx['php']) && is_array($sx['php'])) {
                    $out['php'] = $sx['php']; // {min,maxTested}
                }
                if (!empty($sx['icon_class']) && is_string($sx['icon_class'])) {
                    $out['icon_class'] = trim($sx['icon_class']); // raw: the Modules block validates it
                }
                if (!empty($sx['menu_group']) && is_string($sx['menu_group'])) {
                    $out['menu_group'] = trim($sx['menu_group']); // raw: Plugin\Backend\MenuGroups validates it
                }
                if (!empty($sx['native_menu']) && is_array($sx['native_menu'])) {
                    $out['native_menu'] = $sx['native_menu']; // raw: Model\Menu\NativePlacements validates it
                }
                if (($sx['ai'] ?? false) === true) {
                    $out['ai'] = true; // the module uses the AI connectors (Model\Ai\AiModules)
                }
                if (!empty($sx['release_date']) && is_string($sx['release_date'])) {
                    $out['release_date'] = $sx['release_date'];
                }
                if (!empty($sx['requires']) && is_array($sx['requires'])) {
                    $req = array_values(array_filter(array_map(
                        fn($v) => is_string($v) ? trim($v) : '',
                        $sx['requires']
                    )));
                    if (!empty($req)) {
                        $out['requires'] = $req;
                    }
                }
            }

            // Minimal debug note until you confirm population
            if (empty($out['description']) || empty($out['license']) || empty($out['url'])) {
                $this->log->info('ModuleMeta:getComposerMeta partial', [
                    'module' => $moduleName,
                    'path'   => $file,
                    'has_description' => !empty($out['description']),
                    'has_license'     => !empty($out['license']),
                    'has_url'         => !empty($out['url']),
                ]);
            }

            return $out;
        } catch (\Throwable $e) {
            $this->log->warning('ModuleMeta:getComposerMeta failed', [
                'module' => $moduleName, 'error' => $e->getMessage()
            ]);
            return [];
        }
    }

    /**
     * Convenience: return composer package name (e.g. "smcstylus/module-main-core").
     */
    public function getComposerPackageName(string $moduleName): ?string
    {
        try {
            $json = $this->readComposerJson($moduleName);
            if (is_array($json) && !empty($json['name']) && is_string($json['name'])) {
                return $json['name'];
            }
        } catch (\Throwable) {
            // already logged inside readComposerJson()
        }

        // Fallback derivation: Vendor_Module -> vendor/module-<kebab>
        try {
            $parts = explode('_', $moduleName, 2);
            if (count($parts) === 2) {
                $vendor     = strtolower($parts[0]);
                $modulePart = $parts[1];
                $kebab = strtolower(preg_replace('/([a-z])([A-Z])/', '$1-$2', $modulePart) ?? $modulePart);
                if (strpos($kebab, 'module-') !== 0) {
                    $kebab = 'module-' . ltrim($kebab, '-');
                }
                return $vendor . '/' . $kebab;
            }
        } catch (\Throwable $e) {
            $this->log->warning('ModuleMeta:getComposerPackageName fallback failed', [
                'module' => $moduleName, 'error' => $e->getMessage()
            ]);
        }

        return null;
    }

    /**
     * Read setup_version from module.xml (legacy but still used in your modules).
     */
    private function readModuleXmlVersion(string $moduleName): ?string
    {
        try {
            $etcDir    = $this->moduleDirReader->getModuleDir(Dir::MODULE_ETC_DIR, $moduleName);
            $moduleXml = rtrim($etcDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'module.xml';
            if (!is_file($moduleXml)) {
                return null;
            }
            $xml = simplexml_load_file($moduleXml);
            if (!$xml || !isset($xml->module)) {
                return null;
            }
            $attrs = $xml->module->attributes();
            if (isset($attrs['setup_version'])) {
                $v = (string)$attrs['setup_version'];
                return $v !== '' ? $v : null;
            }
        } catch (\Throwable $e) {
            $this->log->warning('ModuleMeta:readModuleXmlVersion failed', [
                'module' => $moduleName, 'error' => $e->getMessage()
            ]);
        }
        return null;
    }
}
