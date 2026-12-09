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
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;

class Index extends Action implements HttpGetActionInterface
{
    /** Full access only: this is no permission a role can be given, so it is not in the role screen either. */
    public const ADMIN_RESOURCE = 'Magento_Backend::all';

    public function execute()
    {
        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->setActiveMenu('SMCstylus_MainCore::view_as');
        $page->getConfig()->getTitle()->prepend((string)__('View as a Role'));

        return $page;
    }
}
