<?php
/**
 * SMCstylus_MainCore – Saves the admin menu layout.
 *
 * Magento caches the rendered admin menu (tag BACKEND_MAINMENU), so a new
 * layout would only show after a cache flush: the tag is cleaned on change.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Config\Backend;

use Magento\Backend\Block\Menu;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\LocalizedException;
use SMCstylus\MainCore\Model\Config\Source\MenuLayout as Layouts;

class MenuLayout extends Value
{
    /**
     * @inheritdoc
     */
    public function beforeSave()
    {
        if (!in_array((string)$this->getValue(), Layouts::VALUES, true)) {
            throw new LocalizedException(__('The admin menu layout must be submenu, tabs or as declared.'));
        }

        return parent::beforeSave();
    }

    /**
     * @inheritdoc
     */
    public function afterSave()
    {
        if ($this->isValueChanged()) {
            $this->_cacheManager->clean([Menu::CACHE_TAGS]);
        }

        return parent::afterSave();
    }
}
