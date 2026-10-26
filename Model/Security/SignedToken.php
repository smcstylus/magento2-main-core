<?php
/**
 * SMCstylus_MainCore – Signed tokens.
 *
 * HMAC-SHA256 signatures for values a module hands out and later
 * gets back (signed links, short-lived tokens). Each purpose gets
 * its own key, derived from the install's crypt key, so a
 * signature made for one purpose never verifies for another and
 * the crypt key itself never signs anything.
 *
 * Fails closed: without a crypt key (or a purpose) nothing is
 * signed and nothing verifies. A multi-line crypt key (Magento key
 * rotation) is used whole. The key is never logged or returned.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Security;

use Magento\Framework\App\DeploymentConfig;
use Magento\Framework\Exception\LocalizedException;

class SignedToken
{
    /**
     * @var DeploymentConfig
     */
    private DeploymentConfig $deploymentConfig;

    /**
     * @param DeploymentConfig $deploymentConfig
     */
    public function __construct(DeploymentConfig $deploymentConfig)
    {
        $this->deploymentConfig = $deploymentConfig;
    }

    /**
     * Signature of a payload for one purpose: 64 lowercase hex characters.
     *
     * @param string $purpose
     * @param string $payload
     * @return string
     * @throws LocalizedException When the install has no crypt key
     */
    public function sign(string $purpose, string $payload): string
    {
        $key = $this->key($purpose);
        if ($key === '') {
            throw new LocalizedException(__('Signing needs an encryption key in app/etc/env.php.'));
        }
        return hash_hmac('sha256', $payload, $key);
    }

    /**
     * Whether a signature is the one sign() gives for this purpose and payload (constant-time comparison).
     *
     * @param string $purpose
     * @param string $payload
     * @param string $signature
     * @return bool
     */
    public function verify(string $purpose, string $payload, string $signature): bool
    {
        $key = $this->key($purpose);
        return $key !== '' && hash_equals(hash_hmac('sha256', $payload, $key), $signature);
    }

    /**
     * Key of one purpose; empty when there is no crypt key or no purpose.
     *
     * @param string $purpose
     * @return string
     */
    private function key(string $purpose): string
    {
        $crypt = (string)$this->deploymentConfig->get('crypt/key');
        return $crypt === '' || $purpose === '' ? '' : hash_hmac('sha256', $purpose, $crypt);
    }
}
