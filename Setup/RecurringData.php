<?php
/**
 * SMCstylus_MainCore – Module registry download on every setup:upgrade.
 *
 * Best effort: a fresh install gets its local copy of the registry right
 * away; when the remote cannot be reached the upgrade goes on unchanged
 * and the bundled copy serves until the cron job succeeds.
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright Copyright (c) 2026 Mihai-Călin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Setup;

use Magento\Framework\Setup\InstallDataInterface;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use SMCstylus\MainCore\Model\PluginFeed;

class RecurringData implements InstallDataInterface
{
    public function __construct(private readonly PluginFeed $pluginFeed)
    {
    }

    /**
     * @inheritdoc
     */
    public function install(ModuleDataSetupInterface $setup, ModuleContextInterface $context)
    {
        try {
            $this->pluginFeed->refresh();
        } catch (\Throwable $e) {
            // never fail setup:upgrade over the registry; refresh() already logged
        }
    }
}
