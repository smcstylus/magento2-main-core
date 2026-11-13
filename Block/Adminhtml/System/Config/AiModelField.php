<?php
/**
 * SMCstylus_MainCore – Config row: model dropdown of an AI provider, filled from the stored model list (no request).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Block\Adminhtml\System\Config;

use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;
use SMCstylus\MainCore\Model\Ai\ModelStore;
use SMCstylus\MainCore\Model\Ai\Settings;

class AiModelField extends Field
{
    public function __construct(
        Context $context,
        private readonly ModelStore $store,
        private readonly Settings $settings,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function render(AbstractElement $element)
    {
        $provider = (string)($element->getFieldConfig()['smc_provider'] ?? '');
        $models = $this->store->get($provider)['models'];
        if ($this->settings->freeOnly($provider)) {
            $models = array_filter($models, static fn(array $m): bool => $m['free']);
        }
        $options = [['value' => '', 'label' => (string)__('-- Not set --')]];
        $known = [];
        foreach ($models as $m) {
            $known[$m['id']] = true;
            // The provider's display name when it has one, the id beside it: "GPT-6-Luna (gpt-6-luna)".
            $label = $m['label'] !== $m['id'] ? $m['label'] . ' (' . $m['id'] . ')' : $m['id'];
            $options[] = ['value' => $m['id'], 'label' => $label . ($m['free'] ? ' (free)' : '')];
        }
        $saved = (string)$element->getValue();
        if ($saved !== '' && !isset($known[$saved])) {
            $options[] = ['value' => $saved, 'label' => $saved];
        }
        $element->setValues($options);

        return parent::render($element);
    }
}
