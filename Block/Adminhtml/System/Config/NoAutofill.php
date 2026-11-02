<?php
/**
 * SMCstylus_MainCore – Adminhtml: System Config Field Without Browser Autofill.
 *
 * Magento renders encrypted (obscure) settings as password inputs, so the browser
 * fills them, and the text field right before them, with the administrator's saved
 * login; a Save would then store that login as the key. Use it as the frontend_model
 * of the secret field and of the field before it.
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
use Magento\Framework\Data\Form\Element\Password;

class NoAutofill extends Field
{
    /**
     * `new-password` is the value browsers honour for "not your saved login"; the off-screen,
     * unnamed decoy pair takes Chrome's saved-login autofill and is never submitted.
     */
    protected function _getElementHtml(AbstractElement $element)
    {
        // Text and password elements leave `autocomplete` out of their allowed HTML attributes, so it goes in here.
        $value = $element instanceof Password ? 'new-password' : 'off';
        $html = (string)preg_replace('/<input\b(?![^>]*\bautocomplete=)/', '<input autocomplete="' . $value . '"', parent::_getElementHtml($element), 1);

        return '<div aria-hidden="true" style="position:absolute;left:-9999px;top:-9999px;height:0;width:0;overflow:hidden;">'
            . '<input type="text" tabindex="-1" autocomplete="username">'
            . '<input type="password" tabindex="-1" autocomplete="current-password">'
            . '</div>'
            . $html;
    }
}
