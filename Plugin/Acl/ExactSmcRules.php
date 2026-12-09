<?php
/**
 * SMCstylus_MainCore
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright SMCstylus
 * @license   MIT, see the LICENSE file
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Plugin\Acl;

use Magento\Authorization\Model\Acl\Loader\Rule;
use Magento\Framework\Acl;
use Magento\Framework\App\ResourceConnection;

/**
 * Every SMCstylus page of a limited role does exactly what the role says: Yes where a row allows it, No otherwise.
 *
 * Without this, an allow on a parent also lands on its children: a new module without a row showed up by itself in
 * every role that may see "SMCstylus Modules", and a deny row older than that allow had no effect. Parents come
 * first in the resource list, so each resource ends with its own value. Roles with full access are left alone.
 */
class ExactSmcRules
{
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    public function afterPopulateAcl(Rule $subject, $result, Acl $acl)
    {
        $db = $this->resource->getConnection();
        $rules = $this->resource->getTableName('authorization_rule');
        $roles = $db->fetchCol($db->select()->from($this->resource->getTableName('authorization_role'), 'role_id')
            ->where('role_type = ?', \Magento\Authorization\Model\Acl\Role\Group::ROLE_TYPE));
        $limited = array_diff($roles, $db->fetchCol($db->select()->from($rules, 'role_id')
            ->where('resource_id = ?', 'Magento_Backend::all')->where('permission = ?', 'allow')));
        $allowed = [];
        foreach ($db->fetchAll($db->select()->from($rules, ['role_id', 'resource_id'])
            ->where('resource_id LIKE ?', 'SMCstylus%')->where('permission = ?', 'allow')) as $row) {
            $allowed[$row['role_id']][$row['resource_id']] = true;
        }
        foreach ($acl->getResources() as $id) {
            if (!str_starts_with((string)$id, 'SMCstylus')) {
                continue;
            }
            foreach ($limited as $role) {
                if ($acl->hasRole($role)) {
                    isset($allowed[$role][$id]) ? $acl->allow($role, $id) : $acl->deny($role, $id);
                }
            }
        }

        return $result;
    }
}
