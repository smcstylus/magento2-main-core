<?php
/**
 * SMCstylus_MainCore – Lists some SMCstylus pages in Magento's own admin menus too.
 *
 * For every placement whose switch is on (Model\Menu\NativePlacements), after Magento has built (and cached)
 * the menu: the native section is found (by id, then by title) or created at the end of the native menu, the
 * module's name goes at its end as a non-clickable title (icon from Block\Adminhtml\MenuIcons), and copies of
 * its pages go under it with the same action and ACL resource. The originals stay in SMCstylus Tools.
 * Only pages the current admin may open are copied, so a title or a created section never shows empty. A
 * missing parent, section or page is skipped; nothing here may break the admin menu.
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
use Magento\Backend\Model\Menu\Item;
use Magento\Backend\Model\Menu\Item\Factory as ItemFactory;
use Psr\Log\LoggerInterface;
use SMCstylus\MainCore\Model\Menu\NativePlacements;

class NativeMenus
{
    public const PREFIX = 'SMCstylus_MainCore::native_';
    public const SECTION_PREFIX = self::PREFIX . 'section_';

    public function __construct(
        private readonly NativePlacements $placements,
        private readonly ItemFactory $itemFactory,
        private readonly LoggerInterface $logger
    ) {
    }

    /** Id of the module's title in the native menu; its pages are <id>_1, <id>_2... */
    public static function titleId(string $module): string
    {
        return self::PREFIX . NativePlacements::key($module);
    }

    /**
     * Config keeps one menu object per request and returns it on every call: a placement already there is
     * left alone.
     */
    public function afterGetMenu(Config $subject, Menu $menu): Menu
    {
        foreach ($this->placements->enabled() as $module => $placement) {
            try {
                $this->place($menu, $module, $placement);
            } catch (\Throwable $e) {
                $this->logger->warning('SMCstylus MainCore: native menu placement skipped', [
                    'module' => $module, 'exception' => $e->getMessage(),
                ]);
            }
        }
        $this->hideEmpty($menu);

        return $menu;
    }

    /**
     * A section or tab without a link of its own and without a page this user may open is only a dead title: it goes.
     * Runs per request, on the menu of this user; nothing allowed at all (no user yet, during the login) changes nothing.
     */
    private function hideEmpty(Menu $menu): void
    {
        $empty = [];
        if ($this->collectEmpty($menu, $empty)) {
            foreach ($empty as $id) {
                $menu->remove($id);
            }
        }
    }

    /**
     * @param string[] $empty ids to remove, filled here
     * @return bool whether anything in this level is visible
     */
    private function collectEmpty(Menu $menu, array &$empty): bool
    {
        $any = false;
        foreach ($menu as $item) {
            $children = $item->hasChildren() && $this->collectEmpty($item->getChildren(), $empty);
            if ($item->isAllowed() && !$item->isDisabled() && ($item->getAction() || $children)) {
                $any = true;
            } else {
                $empty[] = (string)$item->getId();
            }
        }

        return $any;
    }

    private function place(Menu $menu, string $module, array $placement): void
    {
        $titleId = self::titleId($module);
        $parent = $menu->get($placement['parent']);
        if ($parent === null || $menu->get($titleId) !== null) {
            return;
        }
        $pages = [];
        foreach ($placement['pages'] as $id) {
            $page = $menu->get($id);
            if ($page !== null && $page->getAction() && !$page->isDisabled() && $page->isAllowed()) {
                $pages[] = $page;
            }
        }
        if ($pages === []) {
            return;
        }
        $sources = $menu->getParentItems($pages[0]->getId());
        $source = end($sources);
        $title = $this->itemFactory->create([
            'id' => $titleId,
            'title' => $source instanceof Item ? (string)$source->getTitle() : $module,
            'module' => $module,
            'resource' => 'Magento_Backend::admin',
        ]);
        foreach ($pages as $n => $page) {
            $data = array_diff_key($page->toArray(), array_flip(['sub_menu', 'parent_id', 'sort_index', 'path']));
            $data['id'] = $titleId . '_' . ($n + 1);
            $title->getChildren()->add($this->itemFactory->create($data), null, ($n + 1) * 10);
        }
        // The title and its pages are complete before the section is looked up or created: a created section
        // never stays empty.
        $section = $this->section($parent, $placement);
        if ($section !== null) {
            $this->append($section->getChildren(), $title);
        }
    }

    /** The native section: by id, else by title, else created; null when it can be neither found nor created. */
    private function section(Item $parent, array $placement): ?Item
    {
        $children = $parent->getChildren();
        foreach ($children as $item) {
            if ($placement['section'] !== '' && $item->getId() === $placement['section']) {
                return $item;
            }
        }
        if ($placement['section_title'] === '') {
            return null;
        }
        foreach ($children as $item) {
            if (strcasecmp((string)$item->getTitle(), $placement['section_title']) === 0) {
                return $item;
            }
        }
        $section = $this->itemFactory->create([
            'id' => self::SECTION_PREFIX . trim((string)preg_replace(
                '/[^a-z0-9]+/',
                '_',
                strtolower($parent->getId() . '_' . $placement['section_title'])
            ), '_'),
            'title' => $placement['section_title'],
            'module' => 'SMCstylus_MainCore',
            'resource' => 'Magento_Backend::admin',
        ]);
        $this->append($children, $section);

        return $section;
    }

    /** At the end of a native column or menu. */
    private function append(Menu $menu, Item $item): void
    {
        $keys = array_keys($menu->getArrayCopy());
        $menu->add($item, null, ($keys ? max($keys) : 0) + 10);
    }
}
