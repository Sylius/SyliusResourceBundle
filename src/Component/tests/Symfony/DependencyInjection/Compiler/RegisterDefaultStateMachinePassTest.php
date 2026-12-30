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

namespace Sylius\Resource\Tests\Symfony\DependencyInjection\Compiler;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Sylius\Resource\Symfony\DependencyInjection\Compiler\RegisterDefaultStateMachinePass;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class RegisterDefaultStateMachinePassTest extends TestCase
{
    #[Test]
    #[TestWith(['winzou'])]
    #[TestWith(['symfony'])]
    #[TestWith(['unknown'])]
    public function it_does_not_accept_a_resource_with_an_unavailable_state_machine(string $component): void
    {
        $container = $this->createContainer($component);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage(sprintf('State machine "%s" is not available.', $component));

        (new RegisterDefaultStateMachinePass())->process($container);
    }

    #[Test]
    public function it_accepts_a_resource_with_an_available_state_machine(): void
    {
        $container = $this->createContainer('symfony');
        $container->register('workflow.registry');

        (new RegisterDefaultStateMachinePass())->process($container);

        self::assertSame('symfony', $container->getParameter('sylius.state_machine_component.default'));
    }

    private function createContainer(string $component): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.bundles', []);
        $container->setParameter('sylius.resource.settings', ['state_machine_component' => null]);
        $container->setParameter('sylius.resources', [
            'app.author' => [],
            'app.book' => ['state_machine_component' => $component],
        ]);

        return $container;
    }
}
