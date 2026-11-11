<?php
/**
 * SMCstylus_MainCore – Config row: the connected ChatGPT account, or Connect with ChatGPT + the return-address field.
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
use SMCstylus\MainCore\Model\Ai\ChatGpt\TokenStore;

class ChatGptConnect extends Field
{
    public function __construct(Context $context, private readonly TokenStore $tokens, array $data = [])
    {
        parent::__construct($context, $data);
    }

    protected function _construct()
    {
        parent::_construct();
        $this->setTemplate('SMCstylus_MainCore::system/config/chatgpt-connect.phtml');
    }

    protected function _getElementHtml(AbstractElement $element)
    {
        return $this->_toHtml();
    }

    /** The connected account's email ('' when the token carries none), null when not connected. */
    public function email(): ?string
    {
        return $this->tokens->email();
    }

    public function needsReconnect(): bool
    {
        return $this->tokens->needsReconnect();
    }

    public function actionUrl(string $action): string
    {
        return $this->getUrl('smcmaincore/ai/' . $action);
    }
}
