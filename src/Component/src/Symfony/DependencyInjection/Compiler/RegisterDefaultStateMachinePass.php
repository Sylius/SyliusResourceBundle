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

namespace Sylius\Resource\Symfony\DependencyInjection\Compiler;

use Sylius\Resource\Symfony\ResourceBundleInterface;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Workflow\Workflow;
use winzou\Bundle\StateMachineBundle\winzouStateMachineBundle;

/**
 * Chooses the state machine component of the operations that do not configure one, and checks the ones of the resources.
 */
final class RegisterDefaultStateMachinePass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        /** @var array{state_machine_component: string|null} $settings */
        $settings = $container->getParameter('sylius.resource.settings');
        $stateMachine = $settings['state_machine_component'] ?? $this->guessStateMachine($container);

        $container->setParameter('sylius.state_machine_component.default', null);

        if (ResourceBundleInterface::STATE_MACHINE_WINZOU === $stateMachine) {
            if (!self::isWinzouStateMachineEnabled($container)) {
                throw new \LogicException('You can not use "Winzou" for your state machine if it is not available. Try running "composer require winzou/state-machine-bundle".');
            }

            $container->setParameter('sylius.state_machine_component.default', 'winzou');
            $container->setAlias('sylius.state_machine.operation.default', 'sylius.state_machine.operation.winzou');
        }

        if (ResourceBundleInterface::STATE_MACHINE_SYMFONY === $stateMachine) {
            if (!self::isSymfonyWorkflowEnabled($container)) {
                if (class_exists(Workflow::class)) {
                    throw new \LogicException('You can not use "Symfony" for your state machine if it is not enabled on framework bundle.');
                }

                throw new \LogicException('You can not use "Symfony" for your state machine if it is not available. Try running "composer require symfony/workflow".');
            }

            $container->setParameter('sylius.state_machine_component.default', 'symfony');
            $container->setAlias('sylius.state_machine.operation.default', 'sylius.state_machine.operation.symfony');
        }

        $this->checkResources($container);
    }

    /** @internal */
    public static function isSymfonyWorkflowEnabled(ContainerBuilder $container): bool
    {
        return $container->has('workflow.registry');
    }

    /** @internal */
    public static function isWinzouStateMachineEnabled(ContainerBuilder $container): bool
    {
        /** @var array<string, class-string> $bundles */
        $bundles = $container->getParameter('kernel.bundles');

        return in_array(winzouStateMachineBundle::class, $bundles, true);
    }

    private function checkResources(ContainerBuilder $container): void
    {
        /** @var array<string, array{state_machine_component?: string|null}> $resources */
        $resources = $container->hasParameter('sylius.resources') ? $container->getParameter('sylius.resources') : [];

        foreach ($resources as $configuration) {
            $stateMachine = $configuration['state_machine_component'] ?? null;

            $isAvailable = match ($stateMachine) {
                null => true,
                ResourceBundleInterface::STATE_MACHINE_WINZOU => self::isWinzouStateMachineEnabled($container),
                ResourceBundleInterface::STATE_MACHINE_SYMFONY => self::isSymfonyWorkflowEnabled($container),
                default => false,
            };

            if (!$isAvailable) {
                throw new \LogicException(sprintf('State machine "%s" is not available.', $stateMachine));
            }
        }
    }

    private function guessStateMachine(ContainerBuilder $container): ?string
    {
        if (self::isWinzouStateMachineEnabled($container)) {
            return ResourceBundleInterface::STATE_MACHINE_WINZOU;
        }

        return self::isSymfonyWorkflowEnabled($container) ? ResourceBundleInterface::STATE_MACHINE_SYMFONY : null;
    }
}
