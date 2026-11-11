<?php
/**
 * SMCstylus_MainCore – Options of a provider's default model. Placeholder source; the real options come from the stored model list in Block\...\AiModelField.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class AiModel implements OptionSourceInterface
{
    /** @return list<array{value:string,label:string}> */
    public function toOptionArray(): array
    {
        return [];
    }
}
