<?php
/**
 * SMCstylus_MainCore – Tests the SAVED Google service account key: asks Google for an access token, nothing else.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Controller\Adminhtml\Google;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use SMCstylus\MainCore\Model\Google\ServiceAccountKey;
use SMCstylus\MainCore\Model\Google\ServiceAccountToken;

/**
 * POST only. Answers fixed texts only: never the key, its e-mail or Google's description.
 */
class Test extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_MainCore::config';
    /** Read-only scopes of the products that use the key; a token proves the key, not the access to each product. */
    public const SCOPE = 'https://www.googleapis.com/auth/analytics.readonly https://www.googleapis.com/auth/webmasters.readonly';

    public function __construct(
        Context $context,
        private readonly JsonFactory $jsonFactory,
        private readonly ServiceAccountKey $key,
        private readonly ServiceAccountToken $token
    ) {
        parent::__construct($context);
    }

    /**
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $result = $this->jsonFactory->create();
        $credentials = $this->key->credentials();
        if ($credentials === null) {
            return $result->setData(['ok' => false, 'message' => (string)__('The Google service account key is missing or not valid.')]);
        }
        try {
            // Never the cached token: a key revoked since then must fail here.
            $this->token->fresh($credentials, self::SCOPE);
        } catch (LocalizedException $e) {
            return $result->setData(['ok' => false, 'message' => $e->getMessage()]);
        } catch (\Throwable) {
            return $result->setData(['ok' => false, 'message' => (string)__('The connection test failed.')]);
        }
        return $result->setData(['ok' => true, 'message' => (string)__('The key works: Google issued an access token. Access to each product is checked by its own Test button.')]);
    }
}
