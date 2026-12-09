<?php
/**
 * SMCstylus_MainCore – The Google service-account key setting: stored encrypted; saving it drops the cached
 * access tokens, so the next call (and the Test button) uses the new key.
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright Copyright (c) 2026 Mihai-Călin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Config\Backend;

use Magento\Config\Model\Config\Backend\Encrypted;
use SMCstylus\MainCore\Model\Google\ServiceAccountToken;

class GoogleKey extends Encrypted
{
    /**
     * @inheritdoc
     */
    public function afterSave()
    {
        $this->_cacheManager->clean([ServiceAccountToken::CACHE_TAG]);
        return parent::afterSave();
    }
}
