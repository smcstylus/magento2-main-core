<?php
/**
 * SMCstylus_MainCore – A setting that changes the admin menu.
 *
 * Magento caches the rendered admin menu (tag BACKEND_MAINMENU), so a change would only show after a cache
 * flush: the tag is cleaned when the value changes (admin Save and bin/magento config:set alike).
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

class CleanMenuCache extends Value
{
    /** Read before saving: by afterSave() the stored config already holds the new value. */
    private bool $menuChanged = false;

    /**
     * @inheritdoc
     */
    public function beforeSave()
    {
        $this->menuChanged = $this->isValueChanged();

        return parent::beforeSave();
    }

    /**
     * @inheritdoc
     */
    public function afterSave()
    {
        if ($this->menuChanged) {
            $this->_cacheManager->clean([Menu::CACHE_TAGS]);
        }

        return parent::afterSave();
    }
}
