<?php
/**
 * SMCstylus_MainCore – Whether the current admin has full access (role with Magento_Backend::all).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Ai;

use Magento\Framework\AuthorizationInterface;
use SMCstylus\MainCore\Model\ViewAs;

/**
 * The AI settings and the AI calls page are not a permission a limited role can be given: only full access sees them.
 * While "View as a Role" runs the answer is no, as for the role being viewed.
 */
class FullAdmin
{
    public const RESOURCE = 'Magento_Backend::all';

    public function __construct(
        private readonly AuthorizationInterface $authorization,
        private readonly ViewAs $viewAs
    ) {
    }

    public function isCurrent(): bool
    {
        return $this->viewAs->roleId() === null && $this->authorization->isAllowed(self::RESOURCE);
    }
}
