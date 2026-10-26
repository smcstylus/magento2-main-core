<?php
/**
 * SMCstylus_MainCore – StoreUtil.
 *
 * Helper focused on safe, reusable operations around Magento
 * Store Views (IDs, labels, filtering and admin scope handling).
 *
 * Provides:
 *  • getActiveStores()                    → StoreInterface[] (active, id>0)
 *  • getActiveStoresPairs()               → [{id,label,code,website_id}]
 *  • getActiveStoresAsOptions()           → [{value,label}] for UI components
 *  • isActiveStoreId(int $id)             → bool
 *  • filterValidActiveStoreIds(int[])     → int[] unique, active, sanitized
 *  • getAdminScopeStoreId(Request)        → int (0 for "Default" if missing)
 *  • labelFor(StoreInterface|int)         → "Website / Store"
 *
 * Conventions:
 *  • Store ID 0 = "Default" (admin/global scope). Most Admin forms
 *    accept 0 for “All Store Views”, but when pushing per-store data
 *    you typically want >0. This helper keeps 0 out of "active stores".
 *
 * Logging:
 *  • Channel: smc_maincore → var/log/smcstylus_maincore.log
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Helper;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Api\StoreRepositoryInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\MainCore\Logger\LoggerManager;

class StoreUtil
{
    /** @var \Monolog\Logger */
    private $log;

    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly StoreRepositoryInterface $storeRepo,
        LoggerManager $loggerManager
    ) {
        $this->log = $loggerManager->get('maincore');
    }

    /**
     * Return all active FRONTEND store views (excludes ID 0).
     *
     * @return StoreInterface[]
     */
    public function getActiveStores(): array
    {
        try {
            // StoreRepository::getList returns all stores including ID 0 (admin).
            $stores = [];
            foreach ($this->storeRepo->getList() as $store) {
                if ((int)$store->getId() === 0) {
                    continue;
                }
                if (!$store->isActive()) {
                    continue;
                }
                $stores[] = $store;
            }

            // Sort for predictable UX: by website name, then store name.
            usort($stores, function (StoreInterface $a, StoreInterface $b): int {
                $wa = $a->getWebsite()->getName() ?? '';
                $wb = $b->getWebsite()->getName() ?? '';
                if ($wa !== $wb) {
                    return strcmp($wa, $wb);
                }
                return strcmp((string)$a->getName(), (string)$b->getName());
            });

            return $stores;
        } catch (\Throwable $e) {
            $this->log->error('StoreUtil:getActiveStores failed', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Simple array for AJAX/KO/UI: [{id,label,code,website_id}]
     *
     * @return array<int,array{id:int,label:string,code:string,website_id:int}>
     */
    public function getActiveStoresPairs(): array
    {
        $out = [];
        foreach ($this->getActiveStores() as $s) {
            $out[] = [
                'id'         => (int)$s->getId(),
                'label'      => $this->formatLabel($s),
                'code'       => (string)$s->getCode(),
                'website_id' => (int)$s->getWebsiteId(),
            ];
        }
        return $out;
    }

    /**
     * UI component friendly: [{value:id,label:"Website / Store"}]
     *
     * @return array<int,array{value:int,label:string}>
     */
    public function getActiveStoresAsOptions(): array
    {
        $opts = [];
        foreach ($this->getActiveStores() as $s) {
            $opts[] = [
                'value' => (int)$s->getId(),
                'label' => $this->formatLabel($s),
            ];
        }
        return $opts;
    }

    /**
     * Check if a store id corresponds to an active frontend store view.
     * ID 0 is considered NOT active (by convention for “Default” scope).
     *
     * @param int $storeId
     * @return bool
     */
    public function isActiveStoreId(int $storeId): bool
    {
        if ($storeId <= 0) {
            return false;
        }
        try {
            /** @var StoreInterface $s */
            $s = $this->storeRepo->getById($storeId);
            return $s->isActive();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Normalize, uniquify, and keep only valid active store ids (>0).
     *
     * @param array<int|string> $ids
     * @return int[]
     */
    public function filterValidActiveStoreIds(array $ids): array
    {
        $out = [];
        foreach ($ids as $id) {
            $sid = (int)$id;
            if ($sid > 0 && $this->isActiveStoreId($sid)) {
                $out[$sid] = true; // associative trick for uniqueness
            }
        }
        return array_keys($out);
    }

    /**
     * Determine Admin “current scope” store id from request.
     * If absent or invalid, returns 0 (Default / All Store Views).
     *
     * Works on typical Admin URLs which carry a "store" param.
     *
     * @param RequestInterface $request
     * @return int
     */
    public function getAdminScopeStoreId(RequestInterface $request): int
    {
        $param = $request->getParam('store');
        if ($param === null || $param === '') {
            return 0;
        }
        $sid = (int)$param;
        if ($sid <= 0) {
            return 0;
        }
        return $this->isActiveStoreId($sid) ? $sid : 0;
    }

    /**
     * Get a pretty label for a store: "Website / Store".
     *
     * @param StoreInterface|int $store
     * @return string
     */
    public function labelFor(StoreInterface|int $store): string
    {
        try {
            if (is_int($store)) {
                if ($store === 0) {
                    return __('Default (All Store Views)')->render();
                }
                $store = $this->storeRepo->getById($store);
            }
            if ((int)$store->getId() === 0) {
                return __('Default (All Store Views)')->render();
            }
            return $this->formatLabel($store);
        } catch (\Throwable $e) {
            $this->log->warning('StoreUtil:labelFor failed', ['error' => $e->getMessage()]);
            return (string)$store;
        }
    }

    /**
     * Internal: format "Website / Store" label.
     *
     * @param StoreInterface $s
     * @return string
     */
    private function formatLabel(StoreInterface $s): string
    {
        $website = $s->getWebsite();
        $wName   = $website ? (string)$website->getName() : 'Website';
        return sprintf('%s / %s', $wName, (string)$s->getName());
    }

    /**
     * Convenience: return current store id resolved by StoreManager.
     * NOTE: In Admin area this is often NOT the UI “scope” parameter.
     *
     * @return int
     */
    public function getCurrentStoreId(): int
    {
        try {
            return (int)$this->storeManager->getStore()->getId();
        } catch (LocalizedException $e) {
            $this->log->warning('StoreUtil:getCurrentStoreId failed', ['error' => $e->getMessage()]);
            return 0;
        }
    }
}
