<?php
/**
 * SMCstylus_MainCore – Saves the admin menu layout.
 *
 * Only the three layouts are accepted; the parent cleans the cached admin menu on change.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Config\Backend;

use Magento\Framework\Exception\LocalizedException;
use SMCstylus\MainCore\Model\Config\Source\MenuLayout as Layouts;

class MenuLayout extends CleanMenuCache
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
}
