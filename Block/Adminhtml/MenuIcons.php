<?php
/**
 * SMCstylus_MainCore – Icons for the "SMCstylus Tools" menu.
 *
 * Builds {data-ui-id: inline svg} for every module section in the (grouped) menu and for Main Core's own About
 * pages; js/menu-icons.js puts each svg before its label. Inline svg from the bundled Remix sprite, so the
 * icon font is not loaded on every admin page.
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
use Magento\Backend\Model\Menu\Config;
use Magento\Backend\Model\Menu\Item;
use SMCstylus\MainCore\Model\Icon\ModuleIcon;
use SMCstylus\MainCore\Model\Icon\RemixSvg;
use SMCstylus\MainCore\Plugin\Backend\MenuGroups;

class MenuIcons extends Template
{
    public function __construct(
        Context $context,
        private readonly Config $menuConfig,
        private readonly ModuleIcon $moduleIcon,
        private readonly RemixSvg $svg,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /** @return array<string,string> data-ui-id => svg */
    public function getIcons(): array
    {
        $root = $this->menuConfig->getMenu()->get(MenuGroups::ROOT);
        $icons = [];
        if ($root === null || !$root->hasChildren()) {
            return $icons;
        }
        $this->walk($root, $icons, 0);

        return $icons;
    }

    /**
     * Two levels below the root cover both layouts: group > module section, or module section directly.
     *
     * @param array<string,string> $icons
     */
    private function walk(Item $parent, array &$icons, int $depth): void
    {
        if ($depth > 1 || !$parent->hasChildren()) {
            return;
        }
        foreach ($parent->getChildren() as $item) {
            $this->add($icons, $item);
            $this->walk($item, $icons, $depth + 1);
        }
    }

    /** @param array<string,string> $icons */
    private function add(array &$icons, Item $item): void
    {
        $id = (string)$item->getId();
        $module = strstr($id, '::', true) ?: '';
        if (isset(ModuleIcon::ABOUT[$id])) {
            $class = ModuleIcon::ABOUT[$id];
        } elseif ($module !== '' && $module !== 'SMCstylus_MainCore' && $item->hasChildren()
            && !str_starts_with($id, MenuGroups::GROUP_PREFIX)) {
            $class = $this->moduleIcon->forModule($module);
        } else {
            return;
        }
        $svg = $this->svg->get(substr($class, 3))
            ?? $this->svg->get(substr(ModuleIcon::FALLBACK, 3));
        if ($svg !== null) {
            $icons['menu-' . strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/', '-', $id), '-'))] = $svg;
        }
    }
}
