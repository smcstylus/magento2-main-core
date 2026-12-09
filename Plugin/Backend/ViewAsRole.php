<?php
/**
 * SMCstylus_MainCore
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright SMCstylus
 * @license   MIT, see the LICENSE file
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Plugin\Backend;

use Magento\Backend\Block\Menu;
use Magento\User\Model\User;
use SMCstylus\MainCore\Model\ViewAs;

/**
 * While "view as" runs, the logged-in user answers with the chosen role, and its cached menu is kept apart.
 */
class ViewAsRole
{
    public function __construct(private readonly ViewAs $viewAs)
    {
    }

    public function afterGetAclRole(User $subject, $result)
    {
        $role = $this->viewAs->roleId();

        return $role !== null && $this->viewAs->isCurrentUser((int)$subject->getId()) ? $role : $result;
    }

    public function afterGetCacheKeyInfo(Menu $subject, array $result): array
    {
        $result[] = 'smc_view_as_' . $this->viewAs->roleId();

        return $result;
    }
}
