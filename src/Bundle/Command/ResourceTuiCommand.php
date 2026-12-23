<?php

/*
 * This file is part of the Sylius package.
 *
 * (c) Sylius Sp. z o.o.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Sylius\Bundle\ResourceBundle\Command;

use Sylius\Component\Grid\Tui\TerminalKeys;
use Sylius\Resource\Tui\ResourceBrowserInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * @experimental
 */
#[AsCommand(name: 'sylius:resource:tui', description: 'Manage the resources in the terminal')]
final class ResourceTuiCommand extends Command
{
    public function __construct(
        private readonly ResourceBrowserInterface $browser,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('resource', InputArgument::OPTIONAL, 'The alias of the resource to open, or the name of its index operation')
            ->addOption('snapshot', null, InputOption::VALUE_OPTIONAL, 'Print the screen instead of running, or write it to this file (as HTML for a .html file)', false)
            ->addOption('size', null, InputOption::VALUE_REQUIRED, 'The size of the snapshot, as COLUMNSxROWS', '120x30')
            ->addOption('keys', null, InputOption::VALUE_REQUIRED, 'The keys pressed before the snapshot, comma-separated (a name of TerminalKeys::NAMES like up, enter or escape, or the text typed)', '')
            ->setHelp(
                <<<'EOF'
The <info>%command.name%</info> command lists, creates, updates and deletes the resources with an index on a grid,
through their operations:

  <info>php %command.full_name%</info>

To open a resource right away, pass its alias:

  <info>php %command.full_name% app.subscription</info>

To print the screen without a terminal, after some keys:

  <info>php %command.full_name% app.subscription --snapshot --size=120x30 --keys=down,enter</info>
EOF
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        /** @var string|null $resource */
        $resource = $input->getArgument('resource');

        if (null !== $resource && null === $this->browser->resolve($resource)) {
            $io->error(\sprintf('The resource "%s" has no index on a grid.', $resource));

            return Command::FAILURE;
        }

        /** @var string|false|null $snapshot */
        $snapshot = $input->getOption('snapshot');

        if (false === $snapshot) {
            if (!$input->isInteractive()) {
                $io->error('The resource TUI needs an interactive terminal; use --snapshot to print the screen.');

                return Command::FAILURE;
            }

            $this->browser->run($resource);

            return Command::SUCCESS;
        }

        /** @var string $size */
        $size = $input->getOption('size');

        if (1 !== preg_match('/^(\d+)x(\d+)$/', $size, $matches)) {
            $io->error('The size must be COLUMNSxROWS, like 120x30.');

            return Command::INVALID;
        }

        /** @var string $keys */
        $keys = $input->getOption('keys');
        $html = null !== $snapshot && str_ends_with($snapshot, '.html');
        $screen = $this->browser->snapshot((int) $matches[1], (int) $matches[2], $resource, TerminalKeys::parse($keys), $html);

        if (null === $snapshot) {
            $output->writeln($screen, OutputInterface::OUTPUT_RAW);

            return Command::SUCCESS;
        }

        if (false === @file_put_contents($snapshot, $screen)) {
            $io->error(\sprintf('The screen could not be written to "%s".', $snapshot));

            return Command::FAILURE;
        }

        $output->writeln(\sprintf('The screen is written to <info>%s</info>.', $snapshot));

        return Command::SUCCESS;
    }
}
