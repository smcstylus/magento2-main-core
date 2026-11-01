<?php
/**
 * SMCstylus_MainCore – request-scoped "do not track" flag.
 *
 * A module that opens storefront pages on purpose (for example the JS Bundler collector) calls suppress(); every
 * module that prints tracking code (Google Tag Manager, native Google Analytics) asks isSuppressed() and prints
 * nothing. Magento shares one instance per request (DI shared object), so the flag lives only as long as the
 * request: no session, no cookie, a normal request is never affected.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Tracking;

class Suppression
{
    private ?string $reason = null;

    /**
     * @param string $reason short machine name of who asked for it
     */
    public function suppress(string $reason): void
    {
        $this->reason = $reason !== '' ? $reason : 'unspecified';
    }

    public function isSuppressed(): bool
    {
        return $this->reason !== null;
    }

    public function reason(): ?string
    {
        return $this->reason;
    }
}
