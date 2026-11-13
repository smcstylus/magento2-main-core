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
use Magento\Eav\Model\Entity\Attribute\Source\Table;
use Magento\Framework\App\Area;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\DataObject;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\Phrase;
use Magento\Framework\Phrase\Renderer\Placeholder;
use Magento\Framework\TranslateInterface;
use Magento\Framework\View\DesignInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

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
     *
     * Labels stored per store view (option tables, source model Table) come from the attribute's store. Labels a
     * source model builds with __() (boolean Yes/No, status, custom sources) or from the locale (country names) depend
     * on the locale, so those are read inside withStoreLocale().
     */
    public static function text(AbstractAttribute $attribute, DataObject $entity, int $storeId): string
    {
        $read = static function () use ($attribute, $entity): string {
            $value = $attribute->getFrontend()->getValue($entity);
            // Rendered here, while the store and the locale are set: a Phrase translates when it is cast.
            return is_scalar($value) || $value instanceof \Stringable ? (string)$value : '';
        };
        $translated = $attribute->usesSource() && !$attribute->getSource() instanceof Table;
        return self::inStore($attribute, $storeId, $translated ? static fn(): string => self::withStoreLocale($storeId, $read) : $read);
    }

    /**
     * Runs $read with the attribute set to $storeId. The attribute instance is shared (EAV config), so its store is
     * restored afterwards (unset again when it had none), also when $read throws.
     *
     * @param callable():mixed $read
     * @return mixed what $read returns
     */
    public static function inStore(AbstractAttribute $attribute, int $storeId, callable $read): mixed
    {
        $had = $attribute->hasData('store_id');
        $previous = $attribute->getData('store_id');
        $attribute->setData('store_id', $storeId);
        try {
            return $read();
        } finally {
            $had ? $attribute->setData('store_id', $previous) : $attribute->unsetData('store_id');
        }
    }

    /**
     * Runs $fn as store view $storeId (current store, `general/locale/code`) and returns what it returns. The current
     * store is always switched (cheap): source models cache their options per current store (country of manufacture)
     * and the translator its dictionary, so texts are read from and saved under the target store's keys, never under
     * the caller's. Two locale parts switch only when they are not on that locale already (the caller's request, a
     * store emulation, an outer withStoreLocale()), so nothing is reloaded then:
     * - the locale resolver, which builds locale data such as country names (emulate(), then revert());
     * - the translator, with the frontend area's dictionary; afterwards the previous locale and the area it was using
     *   (the design area, which store emulation sets) are reloaded. Skipped in a bare CLI script that never loaded an
     *   area's translate part (phrases then render the source text through the placeholder renderer, so a load would
     *   be wasted). Web requests, cron and store emulation load it.
     * All of it is put back in a finally block, also when $fn or a load throws. Wrap a loop over many entities in one
     * call: the dictionary is then loaded twice in all, not twice per value.
     *
     * The translator reads DB translations by the current store (`store_id IN (0, current store)`); when it switches,
     * that is $storeId, so those are store 0's and the target store's. Without store emulation the design
     * theme stays the caller's, so the target store's theme translations do not apply: emulate the store around the
     * call when those matter. Edge case: inside an emulation of store X, a store Y with the same locale switches
     * no locale part, so X's theme and DB translations apply (Y is the current store meanwhile).
     *
     * @param callable():mixed $fn
     * @return mixed what $fn returns
     */
    public static function withStoreLocale(int $storeId, callable $fn): mixed
    {
        // Static helper: the shared translator, resolver, store manager, config and design come from the object manager.
        $om = ObjectManager::getInstance();
        $locale = (string)$om->get(ScopeConfigInterface::class)->getValue('general/locale/code', ScopeInterface::SCOPE_STORE, $storeId);
        $resolver = $om->get(ResolverInterface::class);
        $translate = $om->get(TranslateInterface::class);
        $switchResolver = $locale !== '' && $locale !== (string)$resolver->getLocale();
        $previous = (string)$translate->getLocale();
        $switchTranslator = $locale !== '' && $locale !== $previous && !Phrase::getRenderer() instanceof Placeholder;
        $stores = $om->get(StoreManagerInterface::class);
        $previousStore = $stores->getStore()->getId();
        $area = Area::AREA_FRONTEND;
        if ($switchTranslator) {
            try {
                $area = (string)$om->get(DesignInterface::class)->getArea() ?: Area::AREA_FRONTEND;
            } catch (\Throwable) {
                // no area set yet: the frontend default
            }
        }
        $stores->setCurrentStore($storeId);
        $switchResolver && $resolver->emulate($storeId);
        try {
            $switchTranslator && $translate->setLocale($locale)->loadData(Area::AREA_FRONTEND);
            return $fn();
        } finally {
            // Store first: the translator keys its cache and reads its DB rows by the current store.
            $switchResolver && $resolver->revert();
            $stores->setCurrentStore($previousStore);
            $switchTranslator && $translate->setLocale($previous)->loadData($area);
        }
    }
}
