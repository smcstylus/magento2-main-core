<?php
/**
 * SMCstylus_MainCore
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright SMCstylus
 * @license   MIT, see the LICENSE file
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Controller\Adminhtml\Viewas;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use SMCstylus\MainCore\Model\ViewAs;

class Start extends Action implements HttpPostActionInterface
{
    /** Full access only: this is no permission a role can be given, so it is not in the role screen either. */
    public const ADMIN_RESOURCE = 'Magento_Backend::all';

    public function __construct(Context $context, private readonly ViewAs $viewAs)
    {
        parent::__construct($context);
    }

    public function execute()
    {
        $redirect = $this->resultRedirectFactory->create();
        if (!$this->viewAs->start((string)$this->getRequest()->getParam('role_id'))) {
            $this->messageManager->addErrorMessage((string)__('Choose a role with limited access.'));

            return $redirect->setPath('smcmaincore/viewas/index');
        }

        return $redirect->setPath('adminhtml/index/index');
    }
}
