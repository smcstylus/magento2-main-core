<?php
/**
 * SMCstylus_MainCore – Adminhtml: System Config Color Picker Field.
 *
 * Renders a native HTML5 colour swatch next to a system-config text
 * field, so the stored value (a hex string) can also be picked
 * visually. The swatch and the text field are kept in sync through a
 * small script tag rendered via SecureHtmlRenderer, so nothing relies
 * on an inline "onchange" attribute or inline "style" markup.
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
use Magento\Framework\View\Helper\SecureHtmlRenderer;

class ColorPicker extends Field
{
    /** @var SecureHtmlRenderer */
    private SecureHtmlRenderer $secureHtmlRenderer;

    /**
     * @param Context $context
     * @param SecureHtmlRenderer $secureHtmlRenderer
     * @param array $data
     */
    public function __construct(
        Context $context,
        SecureHtmlRenderer $secureHtmlRenderer,
        array $data = []
    ) {
        $this->secureHtmlRenderer = $secureHtmlRenderer;

        parent::__construct($context, $data);
    }

    /**
     * Append a colour swatch input after the regular field markup.
     *
     * @param AbstractElement $element
     * @return string
     */
    protected function _getElementHtml(AbstractElement $element)
    {
        $fieldHtml = $element->getElementHtml();
        $swatchId  = $element->getHtmlId() . '-swatch';
        $swatchValue = $this->normalizeColorValue((string)$element->getData('value'));

        return $fieldHtml
            . $this->renderSwatchInput($swatchId, $swatchValue)
            . $this->renderSwatchStyle()
            . $this->renderSyncScript($swatchId, $element->getHtmlId());
    }

    /**
     * A colour input rejects anything that isn't a full "#rrggbb" value,
     * so an empty/partial stored value falls back to black rather than
     * being silently dropped by the browser.
     *
     * @param string $value
     * @return string
     */
    private function normalizeColorValue(string $value): string
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? $value : '#000000';
    }

    /**
     * @param string $swatchId
     * @param string $value
     * @return string
     */
    private function renderSwatchInput(string $swatchId, string $value): string
    {
        return '<input type="color" id="' . $this->escapeHtmlAttr($swatchId) . '"'
            . ' class="smcstylus-colorpicker-swatch"'
            . ' value="' . $this->escapeHtmlAttr($value) . '" />';
    }

    /**
     * @return string
     */
    private function renderSwatchStyle(): string
    {
        return '<style>'
            . '.smcstylus-colorpicker-swatch{'
            . 'width:34px;height:30px;margin-left:6px;padding:2px;'
            . 'vertical-align:middle;border:1px solid #ada89e;border-radius:2px;cursor:pointer;'
            . '}'
            . '</style>';
    }

    /**
     * Mirror the swatch value into the original text field whenever the
     * swatch changes, without resorting to an inline event attribute.
     *
     * @param string $swatchId
     * @param string $targetHtmlId
     * @return string
     */
    private function renderSyncScript(string $swatchId, string $targetHtmlId): string
    {
        $javascript = 'var target = document.getElementById(\'' . $targetHtmlId . '\');'
            . ' if (target) { target.value = this.value; }';

        return $this->secureHtmlRenderer->renderEventListenerAsTag(
            'onchange',
            $javascript,
            '#' . $swatchId
        );
    }
}
