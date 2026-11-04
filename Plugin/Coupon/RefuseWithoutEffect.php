<?php
/**
 * SMCstylus_MainCore – refuses a coupon code that gives nothing.
 *
 * After Magento applied the code (cart page form, checkout/REST/GraphQL through CouponManagement),
 * a code whose rule gives no discount and no free shipping is taken off the cart again and the
 * customer is told it does not apply. Declared with a high sortOrder so it runs inside other
 * modules' around plugins on the same methods: a module that explains its own codes (Newsletter
 * Coupon) still sees a refused code and replaces this message with its own.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Plugin\Coupon;

use Magento\Checkout\Controller\Cart\CouponPost;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\Escaper;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Message\MessageInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\CouponManagement;
use Magento\Quote\Model\Quote;
use SMCstylus\MainCore\Model\Coupon\Guard;

class RefuseWithoutEffect
{
    /** @var Guard */
    private Guard $guard;

    /** @var CartRepositoryInterface */
    private CartRepositoryInterface $quoteRepository;

    /** @var CheckoutSession */
    private CheckoutSession $checkoutSession;

    /** @var ManagerInterface */
    private ManagerInterface $messageManager;

    /** @var Escaper */
    private Escaper $escaper;

    /**
     * @param Guard $guard
     * @param CartRepositoryInterface $quoteRepository
     * @param CheckoutSession $checkoutSession
     * @param ManagerInterface $messageManager
     * @param Escaper $escaper
     */
    public function __construct(
        Guard $guard,
        CartRepositoryInterface $quoteRepository,
        CheckoutSession $checkoutSession,
        ManagerInterface $messageManager,
        Escaper $escaper
    ) {
        $this->guard = $guard;
        $this->quoteRepository = $quoteRepository;
        $this->checkoutSession = $checkoutSession;
        $this->messageManager = $messageManager;
        $this->escaper = $escaper;
    }

    /**
     * Checkout, REST and GraphQL: the code is taken off and the call fails like an invalid code.
     *
     * @param CouponManagement $subject
     * @param bool $result
     * @param int $cartId
     * @param string $couponCode
     * @return bool
     * @throws NoSuchEntityException
     */
    public function afterSet(CouponManagement $subject, $result, $cartId, $couponCode)
    {
        $quote = $this->quoteRepository->getActive($cartId);
        if (!$this->appliedWithoutEffect($quote, (string)$couponCode)) {
            return $result;
        }
        $subject->remove($cartId);
        throw new NoSuchEntityException(
            __('The coupon code "%1" does not apply to the products in your cart.', trim((string)$couponCode))
        );
    }

    /**
     * Cart page form: Magento's "You used coupon code" becomes the error.
     *
     * @param CouponPost $subject
     * @param mixed $result
     * @return mixed
     */
    public function afterExecute(CouponPost $subject, $result)
    {
        $request = $subject->getRequest();
        $couponCode = trim((string)$request->getParam('coupon_code', ''));
        if ($request->getParam('remove') == 1 || $couponCode === '') {
            return $result;
        }
        $quote = $this->checkoutSession->getQuote();
        if (!$this->appliedWithoutEffect($quote, $couponCode)) {
            return $result;
        }
        $quote->getShippingAddress()->setCollectShippingRates(true);
        $quote->setCouponCode('')->collectTotals();
        $this->quoteRepository->save($quote);

        $escaped = $this->escaper->escapeHtml($couponCode);
        $used = (string)__('You used coupon code "%1".', $escaped);
        $kept = array_filter(
            $this->messageManager->getMessages(true)->getItems(),
            static fn(MessageInterface $m) => !($m->getType() === MessageInterface::TYPE_SUCCESS && $m->getText() === $used)
        );
        $this->messageManager->addMessages($kept);
        $this->messageManager->addErrorMessage(
            __('The coupon code "%1" does not apply to the products in your cart.', $escaped)
        );
        return $result;
    }

    /**
     * @param Quote $quote
     * @param string $couponCode
     * @return bool
     */
    private function appliedWithoutEffect(Quote $quote, string $couponCode): bool
    {
        $couponCode = trim($couponCode);
        return $couponCode !== ''
            && $quote->getItemsCount()
            && strcasecmp((string)$quote->getCouponCode(), $couponCode) === 0
            && $this->guard->refuses($quote->getStoreId())
            && $this->guard->withoutEffect($quote);
    }
}
