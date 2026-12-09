<?php
/**
 * SMCstylus_MainCore
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright SMCstylus
 * @license   MIT, see the LICENSE file
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model;

use Magento\Authorization\Model\Acl\Role\Group;
use Magento\Backend\Model\Auth\Session\Proxy as AuthSession;
use Magento\Framework\App\ResourceConnection;

/**
 * "View as": this admin session sees the admin with the permissions of a chosen role, read only, until it stops.
 * Kept in the session, so it ends with the login and touches no user and no role.
 */
class ViewAs
{
    /** Reads that use POST; everything else that writes is refused while viewing. */
    private const POST_READS = ['smcdashboard/card/load', 'smcdashboard/review/load', 'smcmaincore/viewas/stop'];

    public function __construct(
        private readonly AuthSession $session,
        private readonly ResourceConnection $resource
    ) {
    }

    public function roleId(): ?string
    {
        $role = $this->session->getSmcViewAsRole();

        return $role ? (string)$role : null;
    }

    public function isCurrentUser(int $userId): bool
    {
        return $this->session->hasUser() && (int)$this->session->getUser()->getId() === $userId;
    }

    public function start(string $roleId): bool
    {
        if (!isset($this->roles()[$roleId])) {
            return false;
        }
        $this->session->setSmcViewAsRole($roleId);

        return true;
    }

    public function stop(): void
    {
        $this->session->unsSmcViewAsRole();
    }

    /**
     * @return array<string, string> role id => name, the roles with limited access
     */
    public function roles(): array
    {
        $db = $this->resource->getConnection();
        $full = $db->select()->from($this->resource->getTableName('authorization_rule'), 'role_id')
            ->where('resource_id = ?', 'Magento_Backend::all')->where('permission = ?', 'allow');

        return $db->fetchPairs($db->select()->from($this->resource->getTableName('authorization_role'), ['role_id', 'role_name'])
            ->where('role_type = ?', Group::ROLE_TYPE)->where('role_id NOT IN (?)', $full)->order('role_name'));
    }

    public function roleName(): string
    {
        return $this->roles()[(string)$this->roleId()] ?? '';
    }

    /**
     * Whether a request changes something, so a viewing session may not run it.
     *
     * @param string $path module/controller/action in lower case
     */
    public static function isRefused(string $path, bool $isPost): bool
    {
        if (str_starts_with($path, 'mui/') || in_array($path, self::POST_READS, true)) {
            return false;
        }

        return $isPost || preg_match('#/(?:[a-z]*(?:save|delete|mass|duplicate|sync|send|run|rebuild|flush|clean|import|export|upload|cancel|hold|void|approve))[a-z]*$#', $path) === 1;
    }
}
