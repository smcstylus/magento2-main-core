<?php
/**
 * SMCstylus_MainCore – Localized storefront pages: the URL key of a module's page, set per store view.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Url;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * A module lists the pages it owns in its own etc/di.xml, and keeps the URL key of each one in its own
 * settings (one value per store view, so a new language only needs the settings filled in):
 *
 *   <type name="SMCstylus\MainCore\Model\Url\LocalizedPages"><arguments><argument name="pages" xsi:type="array">
 *     <item name="vouchers" xsi:type="array">
 *       <item name="config" xsi:type="string">smc_newsletter_coupon/urls/vouchers</item>   setting holding the key
 *       <item name="default" xsi:type="string">vouchers</item>                              used when the setting is empty or invalid
 *       <item name="route" xsi:type="string">customer/account/index</item>                  the native page behind the key
 *       <item name="query" xsi:type="array"><item name="section" xsi:type="string">vouchers</item></item>  optional parameters that pick the page
 *     </item>
 *   </argument></arguments></type>
 *
 * Links built with getUrl('customer/account', ['_query' => ['section' => 'vouchers']]) then come out as /<key>
 * (see Plugin\Url\LocalizedPageUrl) and the router sends /<key> to the native page. The native address keeps working.
 */
class LocalizedPages
{
    public const KEY = '/^[a-z0-9][a-z0-9-]*$/';

    /** @var array<string, string[]> normalized route => page ids */
    private array $byRoute = [];

    /** @var array<string, array<string, string>> store id => key => page id */
    private array $keys = [];

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param array<string, array{config: string, default: string, route: string, query?: array<string, string>}> $pages
     */
    public function __construct(private ScopeConfigInterface $scopeConfig, private array $pages = [])
    {
        foreach ($pages as $id => $page) {
            $this->byRoute[self::route($page['route'])][] = (string)$id;
        }
    }

    /** "customer/account" => "customer/account/index"; null for a route that is not plain (wildcards, empty). */
    public static function route(?string $path): ?string
    {
        $path = trim((string)$path, '/');
        if ($path === '' || str_contains($path, '*')) {
            return null;
        }
        return implode('/', array_pad(explode('/', $path), 3, 'index'));
    }

    /** The page ids that live on a route, or an empty list (the quick test for every generated URL). */
    public function onRoute(?string $path): array
    {
        $route = self::route($path);
        return $route === null ? [] : ($this->byRoute[$route] ?? []);
    }

    /** @return array{config: string, default: string, route: string, query?: array<string, string>} */
    public function page(string $id): array
    {
        return $this->pages[$id];
    }

    /** The key of a page in a store view: the setting when valid, else the built-in default. */
    public function key(string $id, ?int $storeId = null): string
    {
        $page = $this->pages[$id];
        $value = strtolower(trim((string)$this->scopeConfig->getValue($page['config'], ScopeInterface::SCOPE_STORE, $storeId), " /"));
        return preg_match(self::KEY, $value) ? $value : $page['default'];
    }

    /** The page whose key is this path in the store view, or null. */
    public function match(string $path, ?int $storeId = null): ?array
    {
        $cacheKey = (string)$storeId;
        if (!isset($this->keys[$cacheKey])) {
            $this->keys[$cacheKey] = [];
            foreach (array_keys($this->pages) as $id) {
                // ponytail: two pages with the same key in one store view: the first declared wins
                $this->keys[$cacheKey] += [$this->key((string)$id, $storeId) => (string)$id];
            }
        }
        $id = $this->keys[$cacheKey][trim($path, '/')] ?? null;
        return $id === null ? null : $this->pages[$id];
    }
}
