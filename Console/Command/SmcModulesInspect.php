<?php
/**
 * SMCstylus_MainCore – CLI: Inspect SMCstylus Modules.
 *
 * Prints a JSON snapshot similar to what the admin block shows:
 *  • Installed modules (name, version, description, license, url, etc.)
 *  • Available modules from the remote-first PluginFeed
 *
 * Usage:
 *   bin/magento smc:modules:inspect [--refresh]
 *
 * Options:
 *   --refresh   Force refresh of the remote feed (ignore cache)
 *
 *  • Read-only; no state changes
 *
 * author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * author    SMCstylus Dev Team <https://www.smcstylus.com/>
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Console\Command;

use Magento\Framework\App\AreaList;
use Magento\Framework\App\State;
use Magento\Framework\Console\Cli;
use Magento\Framework\Module\ModuleListInterface;
use Magento\Framework\App\ProductMetadataInterface;
use SMCstylus\MainCore\Helper\ModuleMeta;
use SMCstylus\MainCore\Model\PluginFeed;
use SMCstylus\MainCore\Logger\LoggerManager;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class SmcModulesInspect extends Command
{
    private const OPT_REFRESH = 'refresh';

    public function __construct(
        private readonly ModuleListInterface $moduleList,
        private readonly ModuleMeta $moduleMeta,
        private readonly PluginFeed $pluginFeed,
        private readonly ProductMetadataInterface $productMeta,
        private readonly LoggerManager $loggerManager,
        private readonly State $appState
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('smc:modules:inspectsmc')
            ->setDescription('Show installed SMCstylus modules and the remote "available" feed (JSON).')
            ->addOption(self::OPT_REFRESH, null, InputOption::VALUE_NONE, 'Force refresh of the remote feed cache');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // Ensure area code for DI that may require it in some environments
        try {
            if (!$this->appState->getAreaCode()) {
                $this->appState->setAreaCode(\Magento\Backend\App\Area\FrontNameResolver::AREA_CODE);
            }
        } catch (\Throwable) {
            // ignore if already set
        }

        $refresh = (bool)$input->getOption(self::OPT_REFRESH);

        $installed = $this->collectInstalled();
        $available = $this->collectAvailable($refresh);

        $payload = [
            'platform'  => [
                'magento' => $this->productMeta->getVersion(),
                'edition' => $this->productMeta->getEdition(),
                'php'     => PHP_VERSION,
            ],
            'installed' => $installed,
            'available' => $available,
        ];

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        
		$output->writeln('<info>🧩 Inspect SMC command</info>');
        $output->writeln('---------------------------------------------');
        $output->writeln($json);

        return Cli::RETURN_SUCCESS;
    }

    /**
     * Build the same structure your admin block expects for INSTALLED modules.
     * Mirrors Modules::getInstalledModules() behavior (read-only).
     */
    private function collectInstalled(): array
    {
        $results = [];
        $all = $this->moduleList->getAll();

        foreach ($all as $name => $meta) {
            if (strpos($name, 'SMCstylus_') !== 0) {
                continue;
            }

            $info     = $this->moduleMeta->getModuleInfo($name);
            $version  = (string)($info['version_effective']
                ?? $info['version_composer']
                ?? $info['version_modulexml']
                ?? ($meta['setup_version'] ?? '')
                ?? '');

            $enabled  = (bool)($info['enabled'] ?? false);
            $composer = (string)($this->moduleMeta->getComposerPackageName($name) ?? '');

            // Composer metadata (best-effort)
            $cmeta        = $this->moduleMeta->getComposerMeta($name);
            $description  = (string)($cmeta['description']  ?? '');
            $license      = (string)($cmeta['license']      ?? '');
            $url          = (string)($cmeta['homepage']     ?? ''); // typical composer field
            $releaseDate  = (string)($cmeta['release_date'] ?? '');
            $compatMage   = isset($cmeta['magento']) && is_array($cmeta['magento']) ? $cmeta['magento'] : null;
            $compatPhp    = isset($cmeta['php'])     && is_array($cmeta['php'])     ? $cmeta['php']     : null;
            $requires     = isset($cmeta['requires'])&& is_array($cmeta['requires'])? $cmeta['requires']: null;

            $results[] = [
                'module'       => $name,
                'title'        => $this->moduleMeta->humanTitle($name),
                'version'      => $version,
                'release_date' => $releaseDate,
                'description'  => $description,
                'url'          => $url,
                'license'      => $license,
                'magento'      => $compatMage,
                'php'          => $compatPhp,
                'requires'     => $requires,
                // extras
                'enabled'      => $enabled,
                'composer'     => $composer,
            ];
        }

        usort($results, static fn(array $a, array $b): int => strcmp($a['module'], $b['module']));
        return $results;
    }

    /**
     * Return normalized "available" feed (remote-first), same shape as admin.
     */
    private function collectAvailable(bool $refresh): array
    {
        try {
            return $this->pluginFeed->getAvailablePlugins($refresh);
        } catch (\Throwable $e) {
            $this->loggerManager->get('maincore')->error('CLI collectAvailable failed', ['e' => $e->getMessage()]);
            return [];
        }
    }
}
