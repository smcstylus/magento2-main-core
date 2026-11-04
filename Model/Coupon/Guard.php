<?php
/**
 * SMCstylus_MainCore – coupon guard: settings and the "does this code do anything" test.
 *
 * Magento keeps a coupon on the cart as soon as its rule validates, even when the rule gives
 * nothing (a 0% discount, no free shipping). Such a code is then stored on the order and, with
 * no discount line, printed next to shipping. withoutEffect() tells whether the cart's coupon
 * gives a discount or free shipping; the plugins and the order observer act on it.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Coupon;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Quote\Model\Quote;
use Magento\SalesRule\Model\CouponFactory;
use Magento\SalesRule\Model\RuleFactory;
use Magento\Store\Model\ScopeInterface;

class Guard
{
    public const XML_REFUSE = 'smc_main_core/coupons/refuse_without_effect';
    public const XML_PLAIN_SHIPPING = 'smc_main_core/coupons/plain_shipping_label';

    /** @var ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /** @var CouponFactory */
    private CouponFactory $couponFactory;

    /** @var RuleFactory */
    private RuleFactory $ruleFactory;

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param CouponFactory $couponFactory
     * @param RuleFactory $ruleFactory
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        CouponFactory $couponFactory,
        RuleFactory $ruleFactory
    ) {
        $this->scopeConfig = $scopeConfig;
        $this->couponFactory = $couponFactory;
        $this->ruleFactory = $ruleFactory;
    }

    /**
     * @param int|string|null $storeId
     * @return bool
     */
    public function refuses($storeId): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_REFUSE, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|string|null $storeId
     * @return bool
     */
    public function plainShipping($storeId): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PLAIN_SHIPPING, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * True when the cart keeps a coupon whose rule gives no discount and no free shipping.
     *
     * Read after Magento collected the totals. A discount counts when the address breakdown
     * (filled while collecting in this request) has an amount for the coupon's rule; without the
     * breakdown any discount on the address counts, so a coupon is never dropped by mistake.
     * Free shipping counts when the rule grants it and its actions matched an item (the rule is
     * among the applied ones). While the shipping method is not known (applying the code) that is
     * enough; once it is ($shippingFree given, at order time) it counts only when shipping really
     * ended up free: a carrier that still charges (table rates) makes it a code that gave nothing.
     *
     * @param Quote $quote
     * @param bool|null $shippingFree null: not known yet; else whether the order's shipping is 0
     * @return bool
     */
    public function withoutEffect(Quote $quote, ?bool $shippingFree = null): bool
    {
        $code = trim((string)$quote->getCouponCode());
        if ($code === '') {
            return false;
        }
        $ruleId = (int)$this->couponFactory->create()->loadByCode($code)->getRuleId();
        if (!$ruleId) {
            return false;
        }
        $rule = $this->ruleFactory->create()->load($ruleId);
        $applied = in_array($ruleId, array_map('intval', explode(',', (string)$quote->getAppliedRuleIds())), true);
        if ($applied && $rule->getSimpleFreeShipping() && $shippingFree !== false) {
            return false;
        }
        foreach ($quote->getAllAddresses() as $address) {
            if ($applied && $rule->getApplyToShipping() && abs((float)$address->getShippingDiscountAmount()) > 0.0001) {
                return false;
            }
            $ext = $address->getExtensionAttributes();
            $discounts = $ext ? $ext->getDiscounts() : null;
            if ($discounts === null) {
                if (abs((float)$address->getDiscountAmount()) > 0.0001) {
                    return false;
                }
                continue;
            }
            foreach ($discounts as $discount) {
                if ((int)$discount->getRuleID() === $ruleId && (float)$discount->getDiscountData()->getAmount() > 0) {
                    return false;
                }
            }
        }
        return true;
    }
}
