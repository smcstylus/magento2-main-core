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
use Magento\Framework\TranslateInterface;
use Magento\Framework\View\DesignInterface;
use Magento\Store\Model\ScopeInterface;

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
     * source model builds with __() (boolean Yes/No, status, country, custom sources) are translated, so those are
     * read inside withStoreLocale().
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
     * Runs $fn with the translator on store view $storeId's locale and returns what it returns. When the translator
     * already has that locale (the caller's request, a store emulation, an outer withStoreLocale()) nothing is switched
     * or reloaded. Otherwise the translator gets the locale with the frontend area's dictionary, and afterwards the
     * previous locale and the area it was using (the design area, which store emulation sets) are put back, also when
     * $fn or the load throws. Wrap a loop over many entities in one call: the dictionary is then loaded twice in all,
     * not twice per value.
     *
     * Phrases render through the translator once an area's translate part is loaded (web requests, cron, store
     * emulation); a bare CLI script that never loaded one renders the source text. Without store emulation only
     * module and language-pack phrases and DB translations of all store views (store 0) apply, not the target store's
     * theme translations: emulate the store around the call when those matter.
     *
     * @param callable():mixed $fn
     * @return mixed what $fn returns
     */
    public static function withStoreLocale(int $storeId, callable $fn): mixed
    {
        // Static helper: the shared translator, config and design come from the object manager.
        $om = ObjectManager::getInstance();
        $translate = $om->get(TranslateInterface::class);
        $locale = (string)$om->get(ScopeConfigInterface::class)->getValue('general/locale/code', ScopeInterface::SCOPE_STORE, $storeId);
        $previous = (string)$translate->getLocale();
        if ($locale === '' || $locale === $previous) {
            return $fn();
        }
        try {
            $area = (string)$om->get(DesignInterface::class)->getArea() ?: Area::AREA_FRONTEND;
        } catch (\Throwable) {
            $area = Area::AREA_FRONTEND; // no area set yet (bare script)
        }
        try {
            $translate->setLocale($locale)->loadData(Area::AREA_FRONTEND);
            return $fn();
        } finally {
            $translate->setLocale($previous)->loadData($area);
        }
    }
}
