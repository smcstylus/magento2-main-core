<?php
/**
 * SMCstylus_MainCore – Dummy Menu Title Controller.
 *
 * Non-clickable section headers in the Admin menu must still
 * point to a valid backend route. This controller simply
 * redirects back to the referrer, effectively making the menu
 * item behave like a visual separator/title.
 *
 * Usage in menu.xml (all SMCstylus modules should reuse this):
 *   action="smcdummymenutitle/index/index"
 *
 *  • ADMIN_RESOURCE is set to Magento_Backend::admin so that
 *    access is permitted for authenticated admins only.
 *  • No state changes; safe idempotent redirect.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Controller\Adminhtml\Smcdummymenutitle;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultFactory;

class Index extends Action
{
    /**
     * ACL resource: generic admin access (read-only redirect).
     * All authenticated admin users can "access" this endpoint.
     */
    public const ADMIN_RESOURCE = 'Magento_Backend::admin';

    /**
     * @var ResultFactory
     */
    private ResultFactory $resultFactoryLocal;

    /**
     * Constructor.
     *
     * We store ResultFactory locally just to make the dependency explicit
     * (it is also available via $this->resultFactory from the parent).
     *
     * @param Context $context
     */
    public function __construct(Context $context)
    {
        parent::__construct($context);
        $this->resultFactoryLocal = $context->getResultFactory();
    }

    /**
     * Execute controller action.
     *
     * The goal is to neutralize clicks on section headers by sending
     * the admin back to the previous page. If no referrer is present,
     * we fall back to the backend dashboard URL.
     *
     * @return Redirect
     */
    public function execute(): Redirect
    {
        /** @var Redirect $result */
        $result = $this->resultFactoryLocal->create(ResultFactory::TYPE_REDIRECT);

        // Get the safest possible referrer; if unavailable, use admin startup.
        $refererUrl = $this->_redirect->getRefererUrl();
        if (!$refererUrl) {
            // Fallback: backend default (startup) page.
            $refererUrl = $this->getUrl('adminhtml/dashboard/index');
        }

        // Send user back to where they were; this keeps menu header effectively non-clickable.
        return $result->setUrl($refererUrl);
    }
}
