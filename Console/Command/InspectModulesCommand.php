<?php
/**
 * SMCstylus_MainCore – CLI: Inspect Modules.
 *
 * Dumps platform + installed + available modules as JSON,
 * using the same data providers as the Admin page.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Console\Command;

use Magento\Framework\App\State;
use Magento\Framework\App\Area;
use Magento\Framework\App\ProductMetadataInterface;
use Magento\Framework\ObjectManagerInterface;
use SMCstylus\MainCore\Block\Adminhtml\Modules as ModulesBlock;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class InspectModulesCommand extends Command
{
    // ❌ Remove $defaultName — Magento won't use it.

    public function __construct(
        private readonly State $appState,
        private readonly ObjectManagerInterface $om,
        private readonly ProductMetadataInterface $productMetadata
    ) {
        parent::__construct();
    }

    /**
     * Explicitly set the command name so Symfony/Magento see it.
     */
    protected function configure(): void
    {
        $this->setName('smc:modules:inspect') // ✅ this fixes “empty name”
             ->setDescription('Dump SMCstylus modules (platform, installed, available) as JSON');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $this->appState->setAreaCode(Area::AREA_ADMINHTML);
        } catch (\Throwable) {
            // ignore if already set
        }

        /** @var ModulesBlock $block */
        $block = $this->om->create(ModulesBlock::class);

        $payload = [
            'platform'  => [
                'magento' => $this->productMetadata->getVersion(),
                'edition' => $this->productMetadata->getEdition(),
                'php'     => PHP_VERSION,
            ],
            'installed' => (array)$block->getInstalledModules(),
            'available' => (array)$block->getAvailableModules(),
        ];
		$output->writeln('<info>🧩 Inspect command</info>');
        $output->writeln('---------------------------------------------');
        $output->writeln(json_encode(
            $payload,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
        ));
        return Command::SUCCESS;
    }
}
