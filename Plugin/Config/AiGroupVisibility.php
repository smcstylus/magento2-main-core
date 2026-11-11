<?php
/**
 * SMCstylus_MainCore – Hides the AI settings group and its sub-groups from admins without full access.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Plugin\Config;

use Magento\Config\Model\Config\Structure\Element\Group;
use SMCstylus\MainCore\Model\Ai\FullAdmin;

class AiGroupVisibility
{
    private const PATH = 'smc_main_core/ai';

    public function __construct(private readonly FullAdmin $fullAdmin)
    {
    }

    public function afterIsVisible(Group $subject, bool $result): bool
    {
        $path = $subject->getPath();

        return $result && !(($path === self::PATH || str_starts_with($path, self::PATH . '/')) && !$this->fullAdmin->isCurrent());
    }
}
