<?php
/**
 * SMCstylus_MainCore – Groups the "SMCstylus Tools" menu by domain.
 *
 * Every module keeps declaring its section under SMCstylus_MainCore::root;
 * this plugin moves the sections under one group item per domain after
 * Magento has built (and cached) the menu, so nothing in a module's menu.xml
 * points at a parent that an older Main Core would not have. A module picks
 * its group with composer.json extra.smcstylus.menu_group; the modules that
 * predate the field are listed here; anything else lands in "Other".
 * Main Core's own section stays first, outside the groups.
 *
 * It also settles the root's place in the sidebar: right below "System", above
 * "Find Partners & Extensions". Magento gives both System and Partners sortOrder 80
 * and bumps the later one to 81, so no root sortOrder can fit between them; Partners
 * moves to 100 instead (the root is 90).
 *
 * The layout "flat" leaves the menu untouched. "tabs" and "submenu" share
 * the grouped tree; menu-layout.js turns it into tabs or an accordion.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Plugin\Backend;

use Magento\Backend\Model\Menu;
use Magento\Backend\Model\Menu\Config;
use Magento\Backend\Model\Menu\Item\Factory as ItemFactory;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Psr\Log\LoggerInterface;
use SMCstylus\MainCore\Helper\ModuleMeta;
use SMCstylus\MainCore\Model\Config\Source\MenuLayout;

class MenuGroups
{
    public const ROOT = 'SMCstylus_MainCore::root';
    public const PARTNERS = 'Magento_Marketplace::partners';
    public const PARTNERS_SORT_ORDER = 100;
    public const GROUP_PREFIX = 'SMCstylus_MainCore::group_';

    /** key => [sort order under the root, title] */
    public const GROUPS = [
        'catalog'   => [100, 'Catalog & Products'],
        'checkout'  => [200, 'Checkout & Customers'],
        'content'   => [300, 'Navigation & Content'],
        'marketing' => [400, 'Marketing & Traffic'],
        'security'  => [500, 'Security'],
        'developer' => [900, 'Development'],
        'other'     => [950, 'Other'],
    ];

    /** Modules released before extra.smcstylus.menu_group existed. */
    private const KNOWN = [
        'SMCstylus_NativeCsvUpdateFix'    => 'catalog',
        'SMCstylus_SyncStoreImages'       => 'catalog',
        'SMCstylus_ProductFilters'        => 'catalog',
        'SMCstylus_ProductShortcodes'     => 'catalog',
        'SMCstylus_ProductTypeAttribute'  => 'catalog',
        'SMCstylus_TabManager'            => 'catalog',
        'SMCstylus_FacadeCalculator'      => 'catalog',
        'SMCstylus_Webp'                  => 'catalog',
        'SMCstylus_GuestVatCheckout'      => 'checkout',
        'SMCstylus_PostcodeNormalizer'    => 'checkout',
        'SMCstylus_CompanyNameNormalizer' => 'checkout',
        'SMCstylus_IcuCalendarFix'        => 'checkout',
        'SMCstylus_MegaMenu'              => 'content',
        'SMCstylus_AdminPreviewLink'      => 'content',
        'SMCstylus_GoogleTagManager'      => 'marketing',
        'SMCstylus_NewsletterCoupon'      => 'marketing',
        'SMCstylus_GeoIPRedirect'         => 'marketing',
        'SMCstylus_CspManager'            => 'security',
        'SMCstylus_GoogleCaptcha'         => 'security',
        'SMCstylus_StagingBridge'         => 'developer',
    ];

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly ItemFactory $itemFactory,
        private readonly ModuleMeta $moduleMeta,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Config keeps one menu object per request and returns it on every call:
     * the work is done once, a second call finds the groups already there.
     */
    public function afterGetMenu(Config $subject, Menu $menu): Menu
    {
        if ($menu->get(self::PARTNERS) !== null && $menu->get(self::ROOT) !== null) {
            $menu->reorder(self::PARTNERS, self::PARTNERS_SORT_ORDER);
        }

        $layout = (string)$this->scopeConfig->getValue(MenuLayout::XML_PATH);
        if ($layout === MenuLayout::FLAT) {
            return $menu;
        }

        $root = $menu->get(self::ROOT);
        if ($root === null || !$root->hasChildren()) {
            return $menu;
        }

        $moves = [];
        foreach ($root->getChildren() as $sortOrder => $item) {
            $id = (string)$item->getId();
            if (str_starts_with($id, self::GROUP_PREFIX)) {
                return $menu;
            }
            $module = strstr($id, '::', true) ?: '';
            if ($module === 'SMCstylus_MainCore') {
                continue;
            }
            $moves[] = [$id, $this->groupOf($module), (int)$sortOrder];
        }

        try {
            foreach (array_unique(array_column($moves, 1)) as $group) {
                $root->getChildren()->add($this->itemFactory->create([
                    'id'       => self::GROUP_PREFIX . $group,
                    'title'    => self::GROUPS[$group][1],
                    'module'   => 'SMCstylus_MainCore',
                    'resource' => 'Magento_Backend::admin',
                ]), null, self::GROUPS[$group][0]);
            }
            foreach ($moves as [$id, $group, $sortOrder]) {
                $menu->move($id, self::GROUP_PREFIX . $group, $sortOrder);
            }
        } catch (\Throwable $e) {
            // A half-grouped menu still lists every page; never break the admin over it.
            $this->logger->warning('SMCstylus MainCore: menu grouping skipped', ['exception' => $e->getMessage()]);
        }

        return $menu;
    }

    private function groupOf(string $module): string
    {
        $declared = (string)($this->moduleMeta->getComposerMeta($module)['menu_group'] ?? '');

        return isset(self::GROUPS[$declared]) ? $declared : (self::KNOWN[$module] ?? 'other');
    }
}
