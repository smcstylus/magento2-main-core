<?php
/**
 * SMCstylus_MainCore – Tab bar with the pages of one module, built from its section in menu.xml.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Block\Adminhtml;

use Magento\Backend\Block\Template;
use Magento\Backend\Model\Menu\Config as MenuConfig;
use Magento\Backend\Model\Menu\Item;

/**
 * One layout block on each page of a module:
 *   <referenceContainer name="page.main.actions">
 *     <block class="SMCstylus\MainCore\Block\Adminhtml\ModuleNav" name="smc.module.nav" before="-">
 *       <arguments><argument name="menu_id" xsi:type="string">Vendor_Module::section</argument></arguments>
 *     </block>
 *   </referenceContainer>
 * Arguments: menu_id (the section; its children become the tabs, in menu order, only those the admin may open),
 * section (Stores > Configuration: render only when the open config section is this one), active (a menu item id
 * that is marked active instead of the one matching the current URL).
 */
class ModuleNav extends Template
{
    /** @var string */
    protected $_template = 'SMCstylus_MainCore::module-nav.phtml';

    public function __construct(
        Template\Context $context,
        private readonly MenuConfig $menuConfig,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /** @return list<array{id:string,label:string,url:string,active:bool}> */
    public function getTabs(): array
    {
        $section = (string)$this->getData('section');
        if ($section !== '' && (string)$this->getRequest()->getParam('section') !== $section) {
            return [];
        }
        $parent = $this->menuConfig->getMenu()->get((string)$this->getData('menu_id'));
        if (!$parent instanceof Item || !$parent->hasChildren()) {
            return [];
        }
        $tabs = [];
        foreach ($parent->getChildren() as $item) {
            if ($item->isAllowed() && !$item->isDisabled() && (string)$item->getAction() !== '') {
                $tabs[] = ['id' => (string)$item->getId(), 'label' => (string)__($item->getTitle()), 'url' => $this->getUrl((string)$item->getAction()),
                    'action' => (string)$item->getAction(), 'active' => false];
            }
        }
        $active = (string)$this->getData('active');
        $index = $active !== '' ? array_search($active, array_column($tabs, 'id'), true) : $this->matching($tabs);
        if ($index !== false && $index !== null) {
            $tabs[$index]['active'] = true;
        }
        return array_map(static function (array $t): array {
            unset($t['action']);
            return $t;
        }, $tabs);
    }

    /** The section title, for the nav's aria-label. */
    public function getLabel(): string
    {
        $parent = $this->menuConfig->getMenu()->get((string)$this->getData('menu_id'));
        return $parent instanceof Item ? (string)__($parent->getTitle()) : '';
    }

    /** The tab whose action is the current page (route/controller/action and its params), else the one on the same controller. */
    private function matching(array $tabs): ?int
    {
        $request = $this->getRequest();
        $here = [$request->getRouteName(), $request->getControllerName(), $request->getActionName()];
        $sameController = null;
        foreach ($tabs as $i => $tab) {
            $parts = explode('/', trim($tab['action'], '/'));
            $route = [$parts[0], $parts[1] ?? 'index', $parts[2] ?? 'index'];
            if ($route[0] !== $here[0] || $route[1] !== $here[1]) {
                continue;
            }
            $paramsMatch = true;
            for ($p = 3; $p + 1 < count($parts); $p += 2) {
                $paramsMatch = $paramsMatch && (string)$request->getParam($parts[$p]) === $parts[$p + 1];
            }
            if ($route[2] === $here[2] && $paramsMatch) {
                return $i;
            }
            if ($paramsMatch) {
                $sameController ??= $i;
            }
        }
        return $sameController;
    }
}
