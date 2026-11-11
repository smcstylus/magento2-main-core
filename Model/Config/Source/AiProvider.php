<?php
/**
 * SMCstylus_MainCore – Options of the default AI provider: the providers switched on in the settings.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use SMCstylus\MainCore\Model\Ai\Providers;
use SMCstylus\MainCore\Model\Ai\Settings;

class AiProvider implements OptionSourceInterface
{
    public function __construct(private readonly Settings $settings)
    {
    }

    /** @return list<array{value:string,label:string}> */
    public function toOptionArray(): array
    {
        $options = [['value' => '', 'label' => __('-- None --')]];
        foreach (Providers::all() as $code => $provider) {
            if ($this->settings->isProviderEnabled($code)) {
                $options[] = ['value' => $code, 'label' => $provider['label']];
            }
        }
        return $options;
    }
}
