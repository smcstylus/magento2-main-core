<?php
/**
 * SMCstylus_MainCore – "SMCstylus Modules" Page Controller.
 *
 * Renders the MainCore landing page listing:
 *  • Installed SMCstylus modules (name, version, enabled)
 *  • Available modules from the remote feed (with local fallback)
 *  • Platform badges (Magento / PHP)
 *
 *  • Gated by ACL: SMCstylus_MainCore::modules
 *  • Read-only; no state changes
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Controller\Adminhtml\Modules;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;

class Index extends Action
{
    /** ACL resource for this page. */
    public const ADMIN_RESOURCE = 'SMCstylus_MainCore::modules';

    /** @var PageFactory */
    private PageFactory $pageFactory;

    public function __construct(Context $context, PageFactory $pageFactory)
    {
        parent::__construct($context);
        $this->pageFactory = $pageFactory;
    }

    /**
     * Build and return the admin result page.
     */
    public function execute(): Page
    {
        /** @var Page $page */
        $page = $this->pageFactory->create();

        // Title + active menu
        $page->getConfig()->getTitle()->prepend(__('SMCstylus Modules'));
        $page->setActiveMenu('SMCstylus_MainCore::modules');

        // Proper backend breadcrumbs API
        $page->addBreadcrumb(__('SMCstylus'), __('SMCstylus'));
        $page->addBreadcrumb(__('Modules'), __('Modules'));

        return $page;
    }
}
