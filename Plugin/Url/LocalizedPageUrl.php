<?php
/**
 * SMCstylus_MainCore – Makes generated links to a localized module page use the store view's URL key.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Plugin\Url;

use Magento\Backend\Model\Url as BackendUrl;
use Magento\Framework\Url;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\MainCore\Model\Url\LocalizedPages;

/** Global (not frontend only): emails sent from the admin and from cron carry storefront links too. */
class LocalizedPageUrl
{
    public function __construct(private LocalizedPages $pages, private StoreManagerInterface $storeManager) {}

    /**
     * @param Url $subject
     * @param callable $proceed
     * @param string|null $routePath
     * @param array|null $routeParams
     * @return string
     */
    public function aroundGetUrl(Url $subject, callable $proceed, $routePath = null, $routeParams = null)
    {
        $ids = is_string($routePath) ? $this->pages->onRoute($routePath) : [];
        if (!$ids || !empty($routeParams['_current']) || $subject instanceof BackendUrl) {
            return $proceed($routePath, $routeParams);
        }
        $query = $routeParams['_query'] ?? [];
        foreach ($ids as $id) {
            $page = $this->pages->page($id);
            $wanted = $page['query'] ?? [];
            if (!is_array($query) || array_diff_assoc($wanted, $query)) {
                continue;
            }
            // the store of the link: the _scope parameter (emails), else the scope set on the URL model, else the current store
            $scope = $routeParams['_scope'] ?? $subject->getData('scope');
            $key = $this->pages->key($id, $scope !== null ? (int)$this->storeManager->getStore($scope)->getId() : null);
            // a leftover key, even null, makes Magento append /index/index to the address
            $rest = array_diff_key($query, $wanted);
            unset($routeParams['_query']);
            if ($rest) {
                $routeParams['_query'] = $rest;
            }
            return $proceed($key, $routeParams);
        }
        return $proceed($routePath, $routeParams);
    }
}
