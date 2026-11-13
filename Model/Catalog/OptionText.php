<?php
/**
 * SMCstylus_MainCore – Attribute value texts of a given store view.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Catalog;

use Magento\Eav\Model\Entity\Attribute\AbstractAttribute;
use Magento\Framework\DataObject;

/**
 * Source models read option texts at the attribute's own store, which is unset on catalog attributes, so they fall
 * back to the CURRENT store (the default store view in cron/CLI, admin in the back office), not the entity's.
 */
final class OptionText
{
    /**
     * The value text of $attribute on $entity as the frontend model shows it, in store view $storeId: select and
     * boolean -> the option label, multiselect -> the labels joined with ", ", anything else -> the value itself.
     * Empty or unknown -> ''.
     */
    public static function text(AbstractAttribute $attribute, DataObject $entity, int $storeId): string
    {
        $value = self::inStore($attribute, $storeId, static fn() => $attribute->getFrontend()->getValue($entity));
        return is_scalar($value) || $value instanceof \Stringable ? (string)$value : '';
    }

    /**
     * Runs $read with the attribute set to $storeId. The attribute instance is shared (EAV config), so its store is
     * restored afterwards, also when $read throws.
     *
     * @param callable():mixed $read
     * @return mixed what $read returns
     */
    public static function inStore(AbstractAttribute $attribute, int $storeId, callable $read): mixed
    {
        $previous = $attribute->getData('store_id');
        $attribute->setData('store_id', $storeId);
        try {
            return $read();
        } finally {
            $attribute->setData('store_id', $previous);
        }
    }
}
