<?php
/**
 * SMCstylus_MainCore – Admin AJAX: starts a ChatGPT sign-in and returns the OpenAI page to open in a new tab.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Controller\Adminhtml\Ai;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use SMCstylus\MainCore\Model\Ai\FullAdmin;
use SMCstylus\MainCore\Model\Ai\ChatGpt\SignInFlow;

class ChatgptStart extends Action implements HttpPostActionInterface
{
    /** Full access only, like the AI settings themselves. */
    public const ADMIN_RESOURCE = 'Magento_Backend::all';

    public function __construct(Context $context, private readonly SignInFlow $flow, private readonly JsonFactory $json, private readonly FullAdmin $fullAdmin)
    {
        parent::__construct($context);
    }

    /** Also closed while "View as a Role" runs. */
    protected function _isAllowed()
    {
        return parent::_isAllowed() && $this->fullAdmin->isCurrent();
    }

    public function execute()
    {
        return $this->json->create()->setData(['url' => $this->flow->start()]);
    }
}
