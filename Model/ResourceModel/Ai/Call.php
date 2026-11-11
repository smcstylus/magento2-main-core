<?php
/**
 * SMCstylus_MainCore – Table smcstylus_maincore_ai_call.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\ResourceModel\Ai;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class Call extends AbstractDb
{
    protected function _construct()
    {
        $this->_init('smcstylus_maincore_ai_call', 'call_id');
    }
}
