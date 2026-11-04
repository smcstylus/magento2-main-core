<?php
/**
 * SMCstylus_MainCore – the shipping total never carries a coupon code.
 *
 * With no discount line, Magento labels shipping "Shipping & Handling (CODE)" (or with the
 * discount description) in the order, invoice and credit memo totals of the storefront, the
 * emails and the admin, and the tax block repeats it in "(Excl.Tax) (CODE)". Declared on
 * Magento\Sales\Block\Order\Totals, so every subclass (admin totals included) gets it; only
 * the trailing " (CODE)" is cut, the rest of the translated label stays.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Plugin\Sales;

use Magento\Sales\Block\Order\Totals;
use SMCstylus\MainCore\Model\Coupon\Guard;

class PlainShippingLabel
{
    private const CODES = ['shipping', 'shipping_incl'];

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
     * @param Totals $subject
     * @param mixed $result
     * @return mixed
     */
    public function afterGetTotals(Totals $subject, $result)
    {
        $source = $subject->getSource();
        if (!is_array($result) || !$source || !$this->guard->plainShipping($source->getStoreId())) {
            return $result;
        }
        $order = $source->getOrder() ?: $source;
        $suffixes = [];
        foreach ([$source, $order] as $object) {
            foreach (['coupon_code', 'discount_description'] as $field) {
                $value = (string)$object->getData($field);
                if ($value !== '') {
                    $suffixes[] = ' (' . $value . ')';
                }
            }
        }
        foreach ($result as $total) {
            if (!is_object($total) || !in_array($total->getCode(), self::CODES, true)) {
                continue;
            }
            $label = (string)$total->getLabel();
            foreach (array_unique($suffixes) as $suffix) {
                if (str_ends_with($label, $suffix)) {
                    $total->setLabel(substr($label, 0, -strlen($suffix)));
                    break;
                }
            }
        }
        return $result;
    }
}
