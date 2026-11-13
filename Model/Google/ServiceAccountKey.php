<?php
/**
 * SMCstylus_MainCore – The one Google service-account key shared by every SMCstylus module.
 *
 * Stores > Configuration > SMCstylus > Main Core > Google. The same service account is used by GA4 (Dashboard) and
 * Search Console (SeoLite): give its e-mail access in each Google product. Pass the result to ServiceAccountToken.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Google;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;

class ServiceAccountKey
{
    /** Default scope only; stored encrypted, registered as sensitive (left out of config:dump). */
    public const PATH = 'smc_main_core/google/service_account_key';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly EncryptorInterface $encryptor
    ) {
    }

    /**
     * The decrypted, decoded key; null when missing or not a service-account key. Never log it.
     *
     * @return array{client_email:string,private_key:string}|null
     */
    public function credentials(): ?array
    {
        $stored = (string)$this->scopeConfig->getValue(self::PATH);
        $json = $stored === '' ? null : json_decode($this->encryptor->decrypt($stored), true);
        return is_array($json) && is_string($json['client_email'] ?? null) && is_string($json['private_key'] ?? null)
            && $json['client_email'] !== '' && $json['private_key'] !== '' ? $json : null;
    }
}
