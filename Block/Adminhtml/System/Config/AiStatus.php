<?php
/**
 * SMCstylus_MainCore – Config row: connection status of an AI provider and the Reload models button (reads the stored state, no request).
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

class AiStatus extends Field
{
    public function __construct(Context $context, private readonly ModelStore $store, array $data = [])
    {
        parent::__construct($context, $data);
    }

    protected function _construct()
    {
        parent::_construct();
        $this->setTemplate('SMCstylus_MainCore::system/config/ai-status.phtml');
    }

    protected function _getElementHtml(AbstractElement $element)
    {
        $this->setData('provider', (string)($element->getFieldConfig()['smc_provider'] ?? ''));
        return $this->_toHtml();
    }

    /** @return array{connected:bool,reason:string,checked_at:int,models:array} */
    public function state(): array
    {
        return $this->store->get((string)$this->getData('provider'));
    }

    public function text(): string
    {
        $s = $this->state();
        if ($s['checked_at'] === 0) {
            return (string)__('Not checked yet. Save the settings or reload the models.');
        }
        $when = $this->_localeDate->formatDateTime(
            new \DateTime('@' . $s['checked_at']),
            \IntlDateFormatter::MEDIUM,
            \IntlDateFormatter::SHORT
        );
        return $s['connected']
            ? (string)__('Connected · %1 models · checked %2', count($s['models']), $when)
            : (string)__('Not connected: %1 (checked %2)', $s['reason'], $when);
    }

    public function refreshUrl(): string
    {
        return $this->getUrl('smcmaincore/ai/refresh');
    }
}
