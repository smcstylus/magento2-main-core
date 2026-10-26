<?php
/**
 * SMCstylus_MainCore – CLI: Dump composer meta for a module.
 *
 * Usage:
 *   bin/magento smc:modules:composer:dump SMCstylus_MainCore | sed -n '/^{/,$p' | jq
 *
 * Safe: read-only, prints exactly what ModuleMeta::getComposerMeta() returns.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Console\Command;

use Magento\Framework\Console\Cli;
use Magento\Framework\Module\ModuleListInterface;
use SMCstylus\MainCore\Helper\ModuleMeta;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class SmcModulesComposerDump extends Command
{
    private const ARG_MODULE = 'module';

    public function __construct(
        private readonly ModuleMeta $moduleMeta,
        private readonly ModuleListInterface $moduleList,
        string $name = null
    ) {
        parent::__construct($name);
    }

    protected function configure(): void
    {
        $this->setName('smc:modules:composer:dump')
            ->setDescription('Dump composer metadata as seen by ModuleMeta::getComposerMeta()')
            ->addArgument(self::ARG_MODULE, InputArgument::REQUIRED, 'Magento module name (e.g. SMCstylus_MainCore)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $module = (string)$input->getArgument(self::ARG_MODULE);

        if (!$module || !isset($this->moduleList->getAll()[$module])) {
            $output->writeln('<error>Module not found or not registered: ' . $module . '</error>');
            return Cli::RETURN_FAILURE;
        }

        $meta = $this->moduleMeta->getComposerMeta($module);

        // JSON strict, fără banner – ca să poți pipă-lui direct în jq
        $output->writeln(json_encode($meta, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        return Cli::RETURN_SUCCESS;
    }
}
