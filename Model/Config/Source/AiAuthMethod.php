<?php
/**
 * SMCstylus_MainCore – Options of the OpenAI sign-in method.
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright Copyright (c) 2026 Mihai-Călin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class AiAuthMethod implements OptionSourceInterface
{
    /** @return list<array{value:string,label:string}> */
    public function toOptionArray(): array
    {
        return [
            ['value' => 'api_key', 'label' => __('API key')],
            ['value' => 'chatgpt', 'label' => __('ChatGPT subscription')],
        ];
    }
}
