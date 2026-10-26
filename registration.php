<?php
/**
 * SMCstylus_MainCore – Module Registration.
 *
 * Registers the MainCore module with Magento. This module
 * centralizes shared admin UI assets, the SMCstylus root menu,
 * the LoggerManager, common helpers, and the remote plugin feed.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

use Magento\Framework\Component\ComponentRegistrar;

// Register the module so Magento can discover it via ComponentRegistrar.
// This must match the module name used in etc/module.xml (<module name="SMCstylus_MainCore" .../>).
ComponentRegistrar::register(
    ComponentRegistrar::MODULE,
    'SMCstylus_MainCore',
    __DIR__
);

// Developer mode only (staging; never production): once the request is done,
// checks the XML of every SMCstylus module that changed since the last check
// (Dev/XmlCheck.php).
if (defined('BP')) {
    register_shutdown_function(static function (): void {
        $env = @include BP . '/app/etc/env.php';
        if (is_array($env) && ($env['MAGE_MODE'] ?? null) === 'developer') {
            \SMCstylus\MainCore\Dev\XmlCheck::runChanged(BP);
        }
    });
}
