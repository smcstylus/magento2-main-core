<?php
/**
 * SMCstylus_MainCore – Remix icon class of a module.
 *
 * One source for the SMCstylus Modules cards and the SMCstylus Tools menu: the module's own composer.json
 * extra.smcstylus.icon_class, else the built-in list below (modules that predate the field), else a neutral mark.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Icon;

use SMCstylus\MainCore\Helper\ModuleMeta;
use SMCstylus\MainCore\Model\PluginFeed;

class ModuleIcon
{
    public const FALLBACK = 'ri-puzzle-line';

    /** Modules released before extra.smcstylus.icon_class existed. */
    public const BUILTIN = [
        'SMCstylus_Blog' => 'ri-article-line',
        'SMCstylus_TabManager' => 'ri-layout-row-line',
        'SMCstylus_FacadeCalculator' => 'ri-calculator-line',
        'SMCstylus_AdminPreviewLink' => 'ri-eye-line',
        'SMCstylus_SyncStoreImages' => 'ri-image-2-line',
        'SMCstylus_ProductFilters' => 'ri-filter-3-line',
        'SMCstylus_StagingBridge' => 'ri-links-line',
        'SMCstylus_MainCore' => 'ri-stack-line',
        'SMCstylus_NativeCsvUpdateFix' => 'ri-file-excel-2-line',
        'SMCstylus_ProductShortcodes' => 'ri-code-box-line',
        'SMCstylus_ProductTypeAttribute' => 'ri-price-tag-2-line',
        'SMCstylus_GuestVatCheckout' => 'ri-percent-line',
        'SMCstylus_CompanyNameNormalizer' => 'ri-text-direction-l',
        'SMCstylus_PostcodeNormalizer' => 'ri-map-2-line',
        'SMCstylus_IcuCalendarFix' => 'ri-calendar-check-line',
        'SMCstylus_CspManager' => 'ri-shield-keyhole-line',
        'SMCstylus_MegaMenu' => 'ri-layout-top-2-line',
    ];

    /** Main Core's own "About SMCstylus" pages in the menu. */
    public const ABOUT = [
        'SMCstylus_MainCore::modules' => 'ri-apps-2-line',
        'SMCstylus_MainCore::help' => 'ri-question-line',
        'SMCstylus_MainCore::config' => 'ri-settings-3-line',
        'SMCstylus_MainCore::view_as' => 'ri-user-shared-line',
        'SMCstylus_MainCore::ai_log' => 'ri-bar-chart-box-ai-line',
        'SMCstylus_MainCore::about' => 'ri-information-line',
    ];

    public function __construct(private readonly ModuleMeta $moduleMeta)
    {
    }

    public function forModule(string $module): string
    {
        $own = (string)($this->moduleMeta->getComposerMeta($module)['icon_class'] ?? '');
        if ($own !== '' && preg_match(PluginFeed::ICON_CLASS_PATTERN, $own)) {
            return $own;
        }

        return self::BUILTIN[$module] ?? self::FALLBACK;
    }
}
