<?php
/**
 * SMCstylus_MainCore – Hands the admin menu layout to menu-layout.js.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Block\Adminhtml;

use Magento\Backend\Block\Template;
use SMCstylus\MainCore\Model\Config\Source\MenuLayout as Layouts;

class MenuLayout extends Template
{
    /** tabs or submenu; empty for the flat layout, which needs no script. */
    public function getLayoutMode(): string
    {
        $layout = (string)$this->_scopeConfig->getValue(Layouts::XML_PATH);

        return in_array($layout, [Layouts::TABS, Layouts::SUBMENU], true) ? $layout : '';
    }
}
