<?php
/**
 * SMCstylus_MainCore – SMCstylus modules that declare they use the AI connectors.
 *
 * A module declares it with "extra": {"smcstylus": {"ai": true}} in its composer.json. Only those modules are listed
 * under "Modules Allowed To Use AI", and only those may call AiService (when switched on there).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Ai;

use Magento\Framework\Module\ModuleListInterface;
use SMCstylus\MainCore\Helper\ModuleMeta;

class AiModules
{
    public function __construct(
        private readonly ModuleListInterface $moduleList,
        private readonly ModuleMeta $moduleMeta
    ) {
    }

    /** @return list<string> enabled SMCstylus modules (MainCore excluded) whose composer.json declares AI use */
    public function names(): array
    {
        return array_values(array_filter($this->moduleList->getNames(), fn(string $m) => $this->uses($m)));
    }

    public function uses(string $module): bool
    {
        return str_starts_with($module, 'SMCstylus_') && $module !== 'SMCstylus_MainCore'
            && $this->moduleList->has($module)
            && ($this->moduleMeta->getComposerMeta($module)['ai'] ?? false) === true;
    }
}
