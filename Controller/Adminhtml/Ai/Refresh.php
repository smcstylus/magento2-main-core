<?php
/**
 * SMCstylus_MainCore – Admin AJAX: re-checks one provider's connection and reloads its stored model list.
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
use SMCstylus\MainCore\Model\Ai\Connector;
use SMCstylus\MainCore\Model\Ai\Providers;

class Refresh extends Action implements HttpPostActionInterface
{
    /** Full access only, like the AI settings themselves. */
    public const ADMIN_RESOURCE = 'Magento_Backend::all';

    public function __construct(
        Context $context,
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
        $code = (string)$this->getRequest()->getParam('provider');
        $result = $this->json->create();
        if (Providers::get($code) === null) {
            return $result->setHttpResponseCode(400)->setData(['connected' => false, 'reason' => (string)__('Unknown provider.'), 'models_count' => 0]);
        }
        $state = $this->connector->check($code);

        return $result->setData([
            'connected' => $state['connected'], 'reason' => $state['reason'], 'models_count' => count($state['models']),
            'checked_at' => $state['checked_at'],
        ]);
    }
}
