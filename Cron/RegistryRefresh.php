<?php
/**
 * SMCstylus_MainCore – Scheduled download of the module registry.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Cron;

use SMCstylus\MainCore\Logger\LoggerManager;
use SMCstylus\MainCore\Model\PluginFeed;

class RegistryRefresh
{
    public function __construct(
        private readonly PluginFeed $pluginFeed,
        private readonly LoggerManager $loggerManager
    ) {
    }

    /**
     * Refreshes the local copy; one warning when no remote source answered.
     */
    public function execute(): void
    {
        try {
            $ok = $this->pluginFeed->refresh();
        } catch (\Throwable $e) {
            $ok = false;
        }
        if (!$ok) {
            $this->loggerManager->get('maincore')->warning('Registry refresh: no remote source could be downloaded, the local copy is kept');
        }
    }
}
