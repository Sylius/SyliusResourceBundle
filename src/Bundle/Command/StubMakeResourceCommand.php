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

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Replaces the resource maker when MakerBundle is not enabled.
 *
 * @internal
 */
#[AsCommand(name: 'sylius:make:resource|make:resource', description: 'Turns a Doctrine entity into a Sylius resource')]
final class StubMakeResourceCommand extends Command
{
    protected function configure(): void
    {
        $this->ignoreValidationErrors();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        (new SymfonyStyle($input, $output))->error('This command needs MakerBundle. Try running "composer require --dev symfony/maker-bundle".');

        return Command::FAILURE;
    }
}
