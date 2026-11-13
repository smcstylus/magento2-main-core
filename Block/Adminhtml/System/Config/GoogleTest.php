<?php
/**
 * SMCstylus_MainCore – "Test" button of the Google service account key.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Block\Adminhtml\System\Config;

use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;

class GoogleTest extends Field
{
    /**
     * @inheritdoc
     */
    protected function _getElementHtml(AbstractElement $element)
    {
        $init = json_encode(['SMCstylus_MainCore/js/google-test' => ['url' => $this->getUrl('smcmaincore/google/test')]]);
        return '<div data-mage-init="' . $this->escapeHtmlAttr($init) . '">'
            . '<button type="button" class="action-default" data-role="run"><span>' . $this->escapeHtml(__('Test')) . '</span></button>'
            . ' <span data-role="result" role="status"></span></div>';
    }
}
