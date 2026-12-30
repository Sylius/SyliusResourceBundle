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

namespace Sylius\Bundle\ResourceBundle\Tests\Command;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sylius\Bundle\ResourceBundle\Command\StubMakeResourceCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class StubMakeResourceCommandTest extends TestCase
{
    #[Test]
    public function it_explains_how_to_install_the_maker_bundle(): void
    {
        $command = new StubMakeResourceCommand();
        $tester = new CommandTester($command);

        $this->assertSame('sylius:make:resource', $command->getName());
        $this->assertSame(['make:resource'], $command->getAliases());
        $this->assertSame(Command::FAILURE, $tester->execute([]));
        $this->assertStringContainsString('symfony/maker-bundle', $tester->getDisplay());
    }
}
