<?php
/**
 * SMCstylus_MainCore
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright SMCstylus
 * @license   MIT, see the LICENSE file
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Block\Adminhtml\ViewAs;

use Magento\Backend\Block\Template;
use SMCstylus\MainCore\Model\ViewAs;

/**
 * The role picker of the View as page, and the bar shown on every admin page while viewing.
 */
class Page extends Template
{
    public function __construct(Template\Context $context, private readonly ViewAs $viewAs, array $data = [])
    {
        parent::__construct($context, $data);
    }

    public function viewAs(): ViewAs
    {
        return $this->viewAs;
    }
}
