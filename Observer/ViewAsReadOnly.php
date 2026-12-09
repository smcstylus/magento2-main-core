<?php
/**
 * SMCstylus_MainCore
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright SMCstylus
 * @license   MIT, see the LICENSE file
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Observer;

use Magento\Framework\App\ActionInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Message\ManagerInterface;
use SMCstylus\MainCore\Model\ViewAs;

/**
 * "View as" only looks: a request that would change something stops here, whatever the chosen role may do.
 */
class ViewAsReadOnly implements ObserverInterface
{
    public function __construct(private readonly ViewAs $viewAs, private readonly ManagerInterface $messages)
    {
    }

    public function execute(Observer $observer): void
    {
        if ($this->viewAs->roleId() === null) {
            return;
        }
        $request = $observer->getEvent()->getRequest();
        $path = strtolower($request->getModuleName() . '/' . $request->getControllerName() . '/' . $request->getActionName());
        if (!ViewAs::isRefused($path, (bool)$request->isPost())) {
            return;
        }
        $action = $observer->getEvent()->getControllerAction();
        $action->getActionFlag()->set('', ActionInterface::FLAG_NO_DISPATCH, true);
        $text = (string)__('View as only shows the pages: nothing can be changed. Go back to your account to work.');
        $response = $action->getResponse();
        if ($request->isXmlHttpRequest()) {
            $response->setHttpResponseCode(403)->setHeader('Content-Type', 'application/json', true)
                ->setBody((string)json_encode(['error' => true, 'message' => $text]));

            return;
        }
        $this->messages->addNoticeMessage($text);
        $response->setRedirect((string)($request->getServer('HTTP_REFERER') ?: $action->getUrl('adminhtml/index/index')));
    }
}
