<?php
/**
 * SMCstylus_MainCore – Admin AJAX: finishes a ChatGPT sign-in from the pasted return address, then re-checks the OpenAI connection.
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
use SMCstylus\MainCore\Model\Ai\AiException;
use SMCstylus\MainCore\Model\Ai\ChatGpt\SignInFlow;
use SMCstylus\MainCore\Model\Ai\Connector;

class ChatgptComplete extends Action implements HttpPostActionInterface
{
    /** Full access only, like the AI settings themselves. */
    public const ADMIN_RESOURCE = 'Magento_Backend::all';

    public function __construct(
        Context $context,
        private readonly SignInFlow $flow,
        private readonly Connector $connector,
        private readonly JsonFactory $json,
        private readonly FullAdmin $fullAdmin
    ) {
        parent::__construct($context);
    }

    /** Also closed while "View as a Role" runs. */
    protected function _isAllowed()
    {
        return parent::_isAllowed() && $this->fullAdmin->isCurrent();
    }

    public function execute()
    {
        $result = $this->json->create();
        try {
            // The pasted address carries the authorization code: it is never logged.
            $email = $this->flow->complete((string)$this->getRequest()->getParam('url'));
        } catch (AiException $e) {
            return $result->setData(['ok' => false, 'message' => $e->getMessage()]);
        } catch (\Throwable $e) {
            return $result->setData(['ok' => false, 'message' => (string)__('The sign-in could not be completed (%1). Start again.', get_class($e))]);
        }
        $state = $this->connector->check('openai');

        return $result->setData(['ok' => true, 'email' => $email, 'connected' => $state['connected'], 'reason' => $state['reason']]);
    }
}
