<?php
/**
 * SMCstylus_MainCore – After the AI settings are saved, re-checks the connection of every switched-on provider whose
 * settings changed (all switched-on providers when the event does not say what changed).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use SMCstylus\MainCore\Model\Ai\Connector;
use SMCstylus\MainCore\Model\Ai\Providers;
use SMCstylus\MainCore\Model\Ai\Settings;

class AiConfigSaved implements ObserverInterface
{
    public function __construct(private readonly Settings $settings, private readonly Connector $connector)
    {
    }

    public function execute(Observer $observer): void
    {
        $changed = $observer->getEvent()->getData('changed_paths');
        foreach (array_keys(Providers::all()) as $code) {
            if ($this->settings->isProviderEnabled($code) && $this->touched($code, $changed)) {
                try {
                    $this->connector->check($code);
                } catch (\Throwable) {
                    // the settings are saved already; the status row shows the last known state
                }
            }
        }
    }

    /** @param mixed $changed the event's changed_paths (null when the event does not carry them) */
    private function touched(string $code, mixed $changed): bool
    {
        if (!is_array($changed)) {
            return true;
        }
        $prefix = 'smc_main_core/ai/p_' . $code . '/';
        foreach ($changed as $path) {
            if (str_starts_with((string)$path, $prefix)) {
                return true;
            }
        }
        return false;
    }
}
