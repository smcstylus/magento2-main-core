<?php
/**
 * SMCstylus_MainCore – Sends /<key> of a localized module page to the native page behind it.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Controller;

use Magento\Framework\App\Action\Forward;
use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\RouterInterface;
use Magento\Framework\Url;
use SMCstylus\MainCore\Model\Url\LocalizedPages;

class PageRouter implements RouterInterface
{
    public function __construct(private ActionFactory $actionFactory, private LocalizedPages $pages) {}

    public function match(RequestInterface $request): ?ActionInterface
    {
        $identifier = trim((string)$request->getPathInfo(), '/');
        $page = $identifier === '' || str_contains($identifier, '/') ? null : $this->pages->match($identifier);
        if ($page === null) {
            return null;
        }
        [$module, $controller, $action] = explode('/', LocalizedPages::route($page['route']));
        $request->setModuleName($module)->setControllerName($controller)->setActionName($action)
            ->setAlias(Url::REWRITE_REQUEST_PATH_ALIAS, $identifier)
            ->setPathInfo('/' . $module . '/' . $controller . '/' . $action);
        foreach ($page['query'] ?? [] as $name => $value) {
            $request->setParam($name, $value);
        }
        return $this->actionFactory->create(Forward::class);
    }
}
