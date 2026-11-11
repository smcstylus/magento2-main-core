<?php
/**
 * SMCstylus_MainCore – Drops the AI settings from a save made by an admin without full access.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Plugin\Config;

use Magento\Backend\Model\Auth\Session\Proxy as AuthSession;
use Magento\Config\Model\Config;
use SMCstylus\MainCore\Model\Ai\FullAdmin;

class AiSaveGuard
{
    public function __construct(private readonly FullAdmin $fullAdmin, private readonly AuthSession $session)
    {
    }

    /**
     * Only a save made from an admin session is guarded; CLI and setup saves (no admin user) keep working.
     *
     * @return array{}
     */
    public function beforeSave(Config $subject): array
    {
        $groups = $subject->getGroups();
        if ($subject->getSection() === 'smc_main_core' && isset($groups['ai']) && $this->session->hasUser() && !$this->fullAdmin->isCurrent()) {
            unset($groups['ai']);
            $subject->setGroups($groups);
        }

        return [];
    }
}
