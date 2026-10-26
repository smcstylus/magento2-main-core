<?php
/**
 * SMCstylus_MainCore – CLI: CSV Log Test Command.
 *
 * Universal CLI utility to test the SMCstylus logging pipeline.
 *
 * Features:
 *  • Writes a test log entry into any SMCstylus log channel
 *  • Default channel: "csvupdate" (backward compatible)
 *  • Allows custom log message via --message
 *  • Displays target log path after write
 *
 * Usage Examples:
 *   php bin/magento smc:csvlog:test
 *   php bin/magento smc:csvlog:test syncstoreimages
 *   php bin/magento smc:csvlog:test maincore --message="manual test log"
 *
 * File Pattern:
 *   var/log/smcstylus_{channel}.log
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Console\Command;

use Magento\Framework\Console\Cli;
use SMCstylus\MainCore\Logger\LoggerManager;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class CsvLogTest extends Command
{
    /** Argument: target log channel name */
    private const ARG_CHANNEL = 'channel';

    /** Option: custom log message */
    private const OPT_MESSAGE = 'message';

    public function __construct(
        private readonly LoggerManager $loggerManager
    ) {
        parent::__construct();
    }

    /**
     * Configure CLI command metadata and options.
     */
    protected function configure(): void
    {
        $this->setName('smc:csvlog:test')
             ->setDescription('Write a test log entry into any SMCstylus log file.')
             ->addArgument(
                 self::ARG_CHANNEL,
                 InputArgument::OPTIONAL,
                 'Channel/module name (default: csvupdate)'
             )
             ->addOption(
                 self::OPT_MESSAGE,
                 'm',
                 InputOption::VALUE_OPTIONAL,
                 'Custom log message'
             );
    }

    /**
     * Execute the command logic.
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // Determine target channel and message
        $channel  = (string)($input->getArgument(self::ARG_CHANNEL) ?: 'csvupdate');
        $message  = (string)($input->getOption(self::OPT_MESSAGE) ?: 'Logger operational');

        // Retrieve logger and target path
        $logger    = $this->loggerManager->get($channel);
        $filePath  = $this->loggerManager->getLogPath($channel);
        $timestamp = date('Y-m-d H:i:s');

        // Write log entry
        $logger->info('[SMCstylus Log Test] ' . $message, [
            'timestamp' => $timestamp,
            'channel'   => $channel,
            'user'      => get_current_user(),
        ]);

        // Output confirmation
        $output->writeln("<info>✅ Log entry written successfully.</info>");
        $output->writeln("  → Channel: <comment>{$channel}</comment>");
        $output->writeln("  → File:    <comment>{$filePath}</comment>");
        $output->writeln("  → Message: {$message}");

        return Cli::RETURN_SUCCESS;
    }
}
