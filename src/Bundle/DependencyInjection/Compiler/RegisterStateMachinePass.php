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

namespace Sylius\Bundle\ResourceBundle\DependencyInjection\Compiler;

use Sylius\Bundle\ResourceBundle\Controller\StateMachine;
use Sylius\Bundle\ResourceBundle\Controller\Workflow;
use Sylius\Resource\Symfony\DependencyInjection\Compiler\RegisterDefaultStateMachinePass;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Registers the state machines of the ResourceController.
 */
final class RegisterStateMachinePass implements CompilerPassInterface
{
    /**
     * @inheritdoc
     */
    public function process(ContainerBuilder $container): void
    {
        (new RegisterDefaultStateMachinePass())->process($container);

        if (RegisterDefaultStateMachinePass::isWinzouStateMachineEnabled($container)) {
            $this->registerStateMachine($container, 'state_machine.winzou', StateMachine::class, 'sm.factory');
        }

        if (RegisterDefaultStateMachinePass::isSymfonyWorkflowEnabled($container)) {
            $this->registerStateMachine($container, 'state_machine.symfony', Workflow::class, 'workflow.registry');
        }

        $default = $container->getParameter('sylius.state_machine_component.default');

        if ('winzou' === $default) {
            $this->registerStateMachine($container, 'state_machine', StateMachine::class, 'sm.factory');
        }

        if ('symfony' === $default) {
            $this->registerStateMachine($container, 'state_machine', Workflow::class, 'workflow.registry');
        }
    }

    /** @param class-string $class */
    private function registerStateMachine(ContainerBuilder $container, string $name, string $class, string $factoryId): void
    {
        $container->register('sylius.resource_controller.' . $name, $class)
            ->setPublic(false)
            ->addArgument(new Reference($factoryId))
        ;
        $container->setAlias('sylius_resource.controller.' . $name, 'sylius.resource_controller.' . $name);
    }
}
