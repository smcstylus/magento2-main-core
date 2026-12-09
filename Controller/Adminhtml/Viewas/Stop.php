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
use Magento\Framework\App\Action\HttpGetActionInterface;
use SMCstylus\MainCore\Model\ViewAs;

class Stop extends Action implements HttpGetActionInterface
{
    public function __construct(Context $context, private readonly ViewAs $viewAs)
    {
        parent::__construct($context);
    }

    /**
     * The chosen role does not hold this permission: whoever is viewing may always come back.
     */
    protected function _isAllowed(): bool
    {
        return $this->viewAs->roleId() !== null;
    }

    public function execute()
    {
        $this->viewAs->stop();

        return $this->resultRedirectFactory->create()->setPath('smcmaincore/viewas/index');
    }
}
