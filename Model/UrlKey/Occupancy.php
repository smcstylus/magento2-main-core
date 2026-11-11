<?php
/**
 * SMCstylus_MainCore
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\UrlKey;

use Magento\Backend\Model\UrlInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Who uses a URL key in a store view, and the first free variant (key, key-1, key-2…).
 * Same rules as Magento: product/category/CMS keys clash on url_rewrite.request_path per store;
 * CMS identifiers also clash on cms_page.identifier in [0, store].
 */
class Occupancy
{
    public const TYPES = ['product', 'category', 'cms-page'];
    private const MAX_TRIES = 100;

    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly StoreManagerInterface $storeManager,
        private readonly UrlInterface $backendUrl
    ) {
    }

    /**
     * @param string $pathPrefix category parent path ("parent/child/"), empty for products and CMS
     * @return array{type:string,id:int,name:string,store_id:int,admin_url:string}|null
     */
    public function find(string $type, string $key, int $storeId, ?int $excludeId = null, string $pathPrefix = ''): ?array
    {
        $this->assertType($type);
        $db = $this->resource->getConnection();
        $stores = $storeId === 0 ? $this->allStoreIds() : [$storeId];

        foreach ($stores as $sid) {
            $select = $db->select()->from($this->resource->getTableName('url_rewrite'), ['url_rewrite_id', 'entity_type', 'entity_id', 'store_id', 'request_path'])
                ->where('store_id = ?', $sid)
                ->where('request_path = ?', $pathPrefix . $key . $this->suffix($type, $sid))
                // Our own 301s are released when a page takes its old path back.
                ->where('NOT (entity_type = ? AND description <=> \'' . RedirectWriter::DESCRIPTION . '\')', 'custom')
                ->limit(1);
            if ($excludeId !== null) {
                $select->where('NOT (entity_type = ? AND entity_id = ' . (int)$excludeId . ')', $type);
            }
            $row = $db->fetchRow($select);
            if ($row && !in_array($row['entity_type'], self::TYPES, true)) {
                return $this->describeRewrite($row);
            }
            if ($row) {
                return $this->describe((string)$row['entity_type'], (int)$row['entity_id'], (int)$row['store_id']);
            }
        }

        if ($type === 'cms-page') {
            $select = $db->select()
                ->from(['p' => $this->resource->getTableName('cms_page')], ['page_id'])
                ->join(['s' => $this->resource->getTableName('cms_page_store')], 's.page_id = p.page_id', ['store_id'])
                ->where('p.identifier = ?', $key)
                ->limit(1);
            if ($storeId !== 0) {
                $select->where('s.store_id IN (?)', [0, $storeId]);
            }
            if ($excludeId !== null) {
                $select->where('p.page_id != ?', $excludeId);
            }
            $row = $db->fetchRow($select);
            if ($row) {
                return $this->describe('cms-page', (int)$row['page_id'], (int)$row['store_id']);
            }
        }

        return null;
    }

    /**
     * First key free in ALL given stores: key, key-1, key-2…
     *
     * @param int[] $storeIds
     * @throws LocalizedException
     */
    public function firstFree(string $type, string $key, array $storeIds, ?int $excludeId = null, string $pathPrefix = ''): string
    {
        for ($i = 0; $i <= self::MAX_TRIES; $i++) {
            $candidate = $i === 0 ? $key : $key . '-' . $i;
            $busy = false;
            foreach ($storeIds as $sid) {
                if ($this->find($type, $candidate, (int)$sid, $excludeId, $pathPrefix) !== null) {
                    $busy = true;
                    break;
                }
            }
            if (!$busy) {
                return $candidate;
            }
        }
        throw new LocalizedException(__('No free URL key found for "%1".', $key));
    }

    /**
     * @return array{type:string,label:string,id:int,name:string,store_id:int,admin_url:string}
     */
    public function describe(string $type, int $id, int $storeId): array
    {
        $db = $this->resource->getConnection();
        [$name, $route, $param, $label] = match ($type) {
            'product' => [$this->eavName('catalog_product', 4, $id, $storeId), 'catalog/product/edit', 'id', __('product')],
            'category' => [$this->eavName('catalog_category', 3, $id, $storeId), 'catalog/category/edit', 'id', __('category')],
            'cms-page' => [(string)$db->fetchOne($db->select()->from($this->resource->getTableName('cms_page'), 'title')
                ->where('page_id = ?', $id)), 'cms/page/edit', 'page_id', __('CMS page')],
        };
        $params = [$param => $id];
        if ($storeId > 0 && $type !== 'cms-page') {
            $params['store'] = $storeId;
        }

        return [
            'type' => $type,
            'label' => (string)$label,
            'id' => $id,
            'name' => $name,
            'store_id' => $storeId,
            'admin_url' => $this->backendUrl->getUrl($route, $params),
        ];
    }

    /**
     * A rewrite that is not one of the three entity types (custom redirects, other modules' pages).
     *
     * @param array<string,mixed> $row
     * @return array{type:string,label:string,id:int,name:string,store_id:int,admin_url:string}
     */
    private function describeRewrite(array $row): array
    {
        return [
            'type' => (string)$row['entity_type'],
            'label' => (string)__('URL rewrite'),
            'id' => (int)$row['url_rewrite_id'],
            'name' => (string)$row['request_path'],
            'store_id' => (int)$row['store_id'],
            'admin_url' => $this->backendUrl->getUrl('adminhtml/url_rewrite/edit', ['id' => (int)$row['url_rewrite_id']]),
        ];
    }

    private function eavName(string $prefix, int $entityTypeId, int $id, int $storeId): string
    {
        $db = $this->resource->getConnection();
        $attr = (int)$db->fetchOne($db->select()->from($this->resource->getTableName('eav_attribute'), 'attribute_id')
            ->where('attribute_code = ?', 'name')->where('entity_type_id = ?', $entityTypeId));
        $link = $prefix === 'catalog_product' ? $this->linkField('catalog_product_entity') : $this->linkField('catalog_category_entity');

        return (string)$db->fetchOne($db->select()->from($this->resource->getTableName($prefix . '_entity_varchar'), 'value')
            ->where('attribute_id = ?', $attr)->where($link . ' = ?', $id)->where('store_id IN (?)', [0, $storeId])
            ->order('store_id DESC')->limit(1));
    }

    private function linkField(string $table): string
    {
        $cols = $this->resource->getConnection()->describeTable($this->resource->getTableName($table));

        return isset($cols['row_id']) ? 'row_id' : 'entity_id';
    }

    private function suffix(string $type, int $storeId): string
    {
        $path = match ($type) {
            'product' => 'catalog/seo/product_url_suffix',
            'category' => 'catalog/seo/category_url_suffix',
            default => null,
        };

        return $path ? (string)$this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId) : '';
    }

    /**
     * @return int[]
     */
    private function allStoreIds(): array
    {
        return array_map(static fn ($s) => (int)$s->getId(), array_values($this->storeManager->getStores()));
    }

    private function assertType(string $type): void
    {
        if (!in_array($type, self::TYPES, true)) {
            throw new \InvalidArgumentException('Unknown URL key type: ' . $type);
        }
    }
}
