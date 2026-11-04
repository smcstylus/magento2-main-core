<?php
/**
 * SMCstylus_MainCore – Where an SMCstylus module's pages are also listed in Magento's own admin menus.
 *
 * A placement comes from the module's composer.json extra.smcstylus.native_menu, else from Main Core's built-in
 * etc/smcstylus_native_menus.json (modules that predate the field). Only installed, enabled modules count; a
 * module with neither never appears. Each placement has a Yes/No switch, smc_main_core/native_menu/<key>, off
 * by default. The schema is documented in ADMIN-MENU-RULES.md (§2.5):
 *
 *   {"parent": "Magento_Sales::sales",          native top-level menu item
 *    "section": "Magento_Sales::sales_operation", optional: existing native section under it, by id
 *    "section_title": "Return requests",          section found by this title, or created with it
 *    "pages": ["SMCstylus_Rma::requests"]}        the module's own clickable menu items, in order
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Menu;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Module\Dir;
use Magento\Framework\Module\Dir\Reader as ModuleDirReader;
use Magento\Framework\Module\ModuleListInterface;
use SMCstylus\MainCore\Helper\ModuleMeta;

class NativePlacements
{
    public const CONFIG_PATH = 'smc_main_core/native_menu';
    public const FILE = 'smcstylus_native_menus.json';

    /** @var array<string,array{parent:string,section:string,section_title:string,pages:list<string>}>|null */
    private ?array $all = null;

    public function __construct(
        private readonly ModuleMeta $moduleMeta,
        private readonly ModuleListInterface $moduleList,
        private readonly ModuleDirReader $dirReader,
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * Every installed, enabled module with a valid placement, A-Z.
     *
     * @return array<string,array{parent:string,section:string,section_title:string,pages:list<string>}>
     */
    public function all(): array
    {
        if ($this->all !== null) {
            return $this->all;
        }
        $builtin = $this->builtin();
        $out = [];
        foreach ($this->moduleList->getNames() as $module) {
            if (!str_starts_with($module, 'SMCstylus_')) {
                continue;
            }
            // An invalid declaration falls back to the built-in entry.
            $placement = self::normalize($module, $this->moduleMeta->getComposerMeta($module)['native_menu'] ?? null)
                ?? self::normalize($module, $builtin[$module] ?? null);
            if ($placement !== null) {
                $out[$module] = $placement;
            }
        }
        ksort($out);

        return $this->all = $out;
    }

    /** Placements whose switch is on. */
    public function enabled(): array
    {
        return array_filter(
            $this->all(),
            fn (string $module): bool => $this->scopeConfig->isSetFlag(self::CONFIG_PATH . '/' . self::key($module)),
            ARRAY_FILTER_USE_KEY
        );
    }

    /** SMCstylus_NewsletterCoupon => newsletter_coupon (the setting's field id). */
    public static function key(string $module): string
    {
        $name = (string)preg_replace('/^SMCstylus_/', '', $module);

        return strtolower((string)preg_replace('/(?<=[a-z0-9])(?=[A-Z])/', '_', $name));
    }

    /** A valid placement, or null. Pages must be the module's own menu items. */
    public static function normalize(string $module, mixed $raw): ?array
    {
        if (!is_array($raw)) {
            return null;
        }
        $str = static fn (string $k): string => is_string($raw[$k] ?? null) ? trim($raw[$k]) : '';
        $pages = array_values(array_unique(array_filter(
            is_array($raw['pages'] ?? null) ? $raw['pages'] : [],
            static fn ($id): bool => is_string($id) && str_starts_with($id, $module . '::')
        )));
        $placement = [
            'parent' => $str('parent'),
            'section' => $str('section'),
            'section_title' => $str('section_title'),
            'pages' => $pages,
        ];
        if ($placement['parent'] === '' || $pages === []
            || ($placement['section'] === '' && $placement['section_title'] === '')) {
            return null;
        }

        return $placement;
    }

    /** @return array<string,mixed> module => raw placement */
    protected function builtin(): array
    {
        $file = $this->dirReader->getModuleDir(Dir::MODULE_ETC_DIR, 'SMCstylus_MainCore') . '/' . self::FILE;
        $json = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;

        return is_array($json) ? $json : [];
    }
}
