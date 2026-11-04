<?php
/**
 * SMCstylus_MainCore – an order never stores a coupon code that gave nothing.
 *
 * sales_model_service_quote_submit_before: when the cart changed after the code was accepted
 * and its rule now gives no discount and no free shipping, the code is dropped from the order
 * and the cart before the order is saved, so it is not stored, counted or shown. Free shipping
 * counts only when the order's shipping really is 0 (a carrier such as table rates may still
 * charge). Orders with any discount are left as they are. Nothing is logged.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Quote\Model\Quote;
use Magento\Sales\Model\Order;
use SMCstylus\MainCore\Model\Coupon\Guard;

class DropCouponWithoutEffect implements ObserverInterface
{
    /** @var Guard */
    private Guard $guard;

    /**
     * @param Guard $guard
     */
    public function __construct(Guard $guard)
    {
        $this->guard = $guard;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $order = $observer->getEvent()->getData('order');
        $quote = $observer->getEvent()->getData('quote');
        if (!$order instanceof Order || !$quote instanceof Quote
            || (string)$quote->getCouponCode() === ''
            || abs((float)$order->getBaseDiscountAmount()) > 0.0001
            || !$this->guard->refuses($quote->getStoreId())
            || !$this->guard->withoutEffect(
                $quote,
                !$order->getIsVirtual() && abs((float)$order->getBaseShippingAmount()) < 0.0001
            )
        ) {
            return;
        }
        $order->setCouponCode(null)->setCouponRuleName(null)->setDiscountDescription(null);
        $quote->setCouponCode(null);
    }
}
