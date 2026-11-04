<?php
/**
 * SMCstylus_MainCore – A "Show in Magento's menus" switch.
 *
 * Labels the switch with the module's name as SMCstylus Tools shows it and says where its pages are added,
 * for example "Sales › Return requests", both translated (the field itself comes from
 * Plugin\Config\NativeMenuFields).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Block\Adminhtml\System\Config;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Model\Menu\Config as MenuConfig;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;
use SMCstylus\MainCore\Model\Menu\NativePlacements;

class NativeMenuField extends Field
{
    public function __construct(
        Context $context,
        private readonly MenuConfig $menuConfig,
        private readonly NativePlacements $placements,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function render(AbstractElement $element)
    {
        $module = (string)($element->getFieldConfig()['smc_module'] ?? '');
        $placement = $this->placements->all()[$module] ?? null;
        if ($placement !== null) {
            try {
                $menu = $this->menuConfig->getMenu();
                $sources = $menu->getParentItems($placement['pages'][0]);
                $source = end($sources);
                if ($source) {
                    $element->setLabel(__((string)$source->getTitle()));
                }
                $parent = $menu->get($placement['parent']);
                $section = $placement['section'] !== '' ? $menu->get($placement['section']) : null;
                $element->setComment($parent === null
                    ? __('Not available: this Magento has no menu %1.', $placement['parent'])
                    : __('Also listed in %1.', __((string)$parent->getTitle()) . ' › '
                        . __($section ? (string)$section->getTitle() : $placement['section_title'])));
            } catch (\Throwable) {
                // the plain field still saves
            }
        }

        return parent::render($element);
    }
}
