<?php
/**
 * SMCstylus_MainCore – Adminhtml: configuration section header.
 *
 * Renders a field as a plain banner: the field control itself is dropped and
 * only the comment written in system.xml is printed, which lets a section open
 * with a short block of links or notes instead of an input.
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

class Head extends Field
{
    /**
     * Print only the comment, wrapped so the section can style it.
     *
     * The comment is authored in system.xml by the extension itself, never by
     * user input, so it is emitted as the markup it already is.
     *
     * @param AbstractElement $element
     * @return string
     */
    public function render(AbstractElement $element)
    {
        $comment = (string)$element->getComment();

        if (trim($comment) === '') {
            return '';
        }

        return '<div class="smcstylus-config-head">' . $comment . '</div>';
    }
}
