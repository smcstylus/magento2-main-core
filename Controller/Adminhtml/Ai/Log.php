<?php
/**
 * SMCstylus_MainCore – The AI calls page.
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
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\View\Result\PageFactory;
use SMCstylus\MainCore\Model\Ai\FullAdmin;

class Log extends Action implements HttpGetActionInterface
{
    /** Full access only, like the AI settings themselves. */
    public const ADMIN_RESOURCE = 'Magento_Backend::all';

    public function __construct(
        Context $context,
        private readonly PageFactory $pageFactory,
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
        $page = $this->pageFactory->create();
        $page->setActiveMenu('SMCstylus_MainCore::ai_log');
        $page->getConfig()->getTitle()->prepend(__('AI Calls'));

        return $page;
    }
}
