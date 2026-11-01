<?php
/**
 * SMCstylus_MainCore – LIKE Escape.
 *
 * Builds a "contains" pattern for a SQL LIKE from user input, with
 * %, _ and the backslash escaped so they match literally.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Db;

final class LikeEscape
{
    public static function contains(string $q): string
    {
        return '%' . addcslashes($q, '%_\\') . '%';
    }
}
