<?php
/**
 * SMCstylus_MainCore – Layouts of the "SMCstylus Tools" admin menu.
 *
 * flat:    one column per module, exactly as the modules declare it.
 * tabs:    modules grouped by domain, one tab per group.
 * submenu: group → module → pages; a module opens its pages on click.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class MenuLayout implements OptionSourceInterface
{
    public const XML_PATH = 'smc_main_core/menu/layout';

    public const FLAT = 'flat';
    public const TABS = 'tabs';
    public const SUBMENU = 'submenu';

    public const VALUES = [self::FLAT, self::TABS, self::SUBMENU];

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::SUBMENU, 'label' => __('Submenu: group, then module, then its pages')],
            ['value' => self::TABS, 'label' => __('Tabs: one tab per group')],
            ['value' => self::FLAT, 'label' => __('As declared: one column per module')],
        ];
    }
}
