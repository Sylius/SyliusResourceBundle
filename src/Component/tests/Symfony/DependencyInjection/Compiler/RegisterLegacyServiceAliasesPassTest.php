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
use PHPUnit\Framework\TestCase;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository as LegacyEntityRepository;
use Sylius\Bundle\ResourceBundle\Storage\SessionStorage as LegacySessionStorage;
use Sylius\Resource\Doctrine\ORM\EntityRepository;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;
use Sylius\Resource\Storage\SessionStorage;
use Sylius\Resource\Symfony\DependencyInjection\Compiler\RegisterLegacyServiceAliasesPass;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

final class RegisterLegacyServiceAliasesPassTest extends TestCase
{
    private const LEGACY_SESSION_STORAGE = 'Sylius\\Bundle\\ResourceBundle\\Storage\\SessionStorage';

    private const LEGACY_ENTITY_REPOSITORY = 'Sylius\\Bundle\\ResourceBundle\\Doctrine\\ORM\\EntityRepository';

    #[Test]
    public function it_registers_a_deprecated_legacy_alias_for_the_services_named_after_a_former_bundle_class(): void
    {
        $container = $this->createContainer();

        $this->process($container);

        $alias = $container->getAlias(self::LEGACY_SESSION_STORAGE);
        self::assertSame(SessionStorage::class, (string) $alias);
        self::assertTrue($alias->isPublic());
        self::assertTrue($alias->isDeprecated());
    }

    #[Test]
    public function it_autowires_the_repositories_by_argument_name_with_the_legacy_type(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition('app.repository.book', new Definition(\stdClass::class));
        $container->registerAliasForArgument('app.repository.book', EntityRepository::class, 'book repository');

        $this->process($container);

        self::assertSame(\stdClass::class, $container->findDefinition(self::LEGACY_ENTITY_REPOSITORY . ' $bookRepository')->getClass());
        self::assertSame('app.repository.book', (string) $container->getAlias(self::LEGACY_ENTITY_REPOSITORY . ' $bookRepository'));
        self::assertFalse($container->has(self::LEGACY_ENTITY_REPOSITORY));
    }

    #[Test]
    public function it_registers_an_alias_with_the_new_name_for_the_services_registered_with_their_legacy_name(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition(self::LEGACY_SESSION_STORAGE, new Definition(\stdClass::class));

        $this->process($container);

        self::assertSame(self::LEGACY_SESSION_STORAGE, (string) $container->getAlias(SessionStorage::class));
    }

    #[Test]
    public function it_points_a_bundle_alias_to_its_legacy_id_when_the_application_overrides_it(): void
    {
        $container = $this->createContainer();
        $container->setAlias(self::LEGACY_SESSION_STORAGE, 'app.storage');

        $this->process($container);

        self::assertSame(self::LEGACY_SESSION_STORAGE, (string) $container->getAlias(SessionStorage::class));
        self::assertSame('app.storage', (string) $container->getAlias(self::LEGACY_SESSION_STORAGE));
    }

    #[Test]
    public function it_keeps_a_bundle_alias_that_the_application_overrides_with_the_new_id(): void
    {
        $container = $this->createContainer();
        $container->setAlias(self::LEGACY_SESSION_STORAGE, 'app.storage');
        $container->setAlias(SessionStorage::class, 'app.other_storage');

        $this->process($container);

        self::assertSame('app.other_storage', (string) $container->getAlias(SessionStorage::class));
    }

    #[Test]
    public function it_applies_the_decorators_of_a_legacy_id_to_the_new_one(): void
    {
        $container = $this->createContainer();
        $container->setAlias('app.new_name', SessionStorage::class)->setPublic(true);
        $container->setDefinition('app.decorator', (new Definition(\stdClass::class))->setDecoratedService(self::LEGACY_SESSION_STORAGE));

        $this->compile($container);

        self::assertSame(\stdClass::class, $container->findDefinition('app.new_name')->getClass());
    }

    #[Test]
    public function it_applies_the_bindings_of_a_legacy_type_to_the_new_one(): void
    {
        $container = $this->createContainer();
        $container->setDefinition('app.consumer', (new Definition(SessionStorageConsumer::class))
            ->setAutowired(true)
            ->setPublic(true)
            ->setBindings([self::LEGACY_SESSION_STORAGE => new Reference('app.storage')]));

        $this->compile($container);

        self::assertSame('app.storage', (string) $container->getDefinition('app.consumer')->getArgument(0));
    }

    #[Test]
    public function it_removes_the_legacy_alias_of_a_service_removed_by_another_pass(): void
    {
        $container = $this->createContainer();
        $this->process($container);
        $container->removeAlias(SessionStorage::class);

        $this->process($container);

        self::assertFalse($container->has(self::LEGACY_SESSION_STORAGE));
        self::assertFalse($container->has(SessionStorage::class));
    }

    #[Test]
    public function it_removes_the_new_alias_of_a_service_registered_with_its_legacy_name_and_removed_by_another_pass(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition(self::LEGACY_SESSION_STORAGE, new Definition(\stdClass::class));
        $this->process($container);
        $container->removeDefinition(self::LEGACY_SESSION_STORAGE);

        $this->process($container);

        self::assertFalse($container->has(self::LEGACY_SESSION_STORAGE));
        self::assertFalse($container->has(SessionStorage::class));
    }

    #[Test]
    public function it_applies_the_decorators_of_a_new_id_to_the_service_kept_under_its_legacy_id(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition(self::LEGACY_SESSION_STORAGE, new Definition(\ArrayObject::class));
        $container->setAlias(SessionStorage::class, self::LEGACY_SESSION_STORAGE);
        $container->setAlias('app.legacy_name', self::LEGACY_SESSION_STORAGE)->setPublic(true);
        $container->setDefinition('app.decorator', (new Definition(\stdClass::class))->setDecoratedService(SessionStorage::class));

        $this->compile($container);

        self::assertSame(\stdClass::class, $container->findDefinition('app.legacy_name')->getClass());
    }

    #[Test]
    public function it_autowires_the_repositories_with_an_intersection_of_the_legacy_type_and_another_one(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition('app.repository.book', new Definition(EntityRepository::class))->setSynthetic(true)->setPublic(true);
        $container->registerAliasForArgument('app.repository.book', EntityRepository::class, 'book repository');
        $container->registerAliasForArgument('app.repository.book', RepositoryInterface::class, 'book repository');
        $container->setDefinition('app.consumer', (new Definition(IntersectionTypeConsumer::class))->setAutowired(true)->setPublic(true));

        $this->compile($container);

        self::assertSame('app.repository.book', (string) $container->getDefinition('app.consumer')->getArgument(0));
    }

    #[Test]
    public function it_applies_the_bindings_of_a_new_type_to_the_legacy_one(): void
    {
        $container = $this->createContainer();
        $container->setDefinition('app.consumer', (new Definition(LegacySessionStorageConsumer::class))
            ->setAutowired(true)
            ->setPublic(true)
            ->setBindings([SessionStorage::class => new Reference('app.storage')]));

        $this->compile($container);

        self::assertSame('app.storage', (string) $container->getDefinition('app.consumer')->getArgument(0));
    }

    #[Test]
    public function it_gives_the_same_target_to_the_new_alias_of_an_argument(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition('app.repository.book', new Definition(\stdClass::class));
        $container->setAlias(self::LEGACY_ENTITY_REPOSITORY . ' $bookRepository', 'app.repository.book');

        $this->process($container);

        self::assertSame('app.repository.book', (string) $container->getAlias(EntityRepository::class . ' $bookRepository'));
    }

    private function createContainer(): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setDefinition('sylius.storage.session', new Definition(\ArrayObject::class));
        $container->setDefinition('app.storage', new Definition(\stdClass::class))->setPublic(true);
        $container->setDefinition('app.other_storage', new Definition(\stdClass::class));
        $container->setAlias(SessionStorage::class, 'sylius.storage.session')->setPublic(true);
        $container->setParameter(RegisterLegacyServiceAliasesPass::BUNDLE_ALIASES_PARAMETER, [
            SessionStorage::class => 'sylius.storage.session',
        ]);

        return $container;
    }

    private function process(ContainerBuilder $container): void
    {
        (new RegisterLegacyServiceAliasesPass())->process($container);
    }

    private function compile(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new RegisterLegacyServiceAliasesPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, -1024);
        $container->compile();
    }
}

final class SessionStorageConsumer
{
    public function __construct(public readonly SessionStorage $storage)
    {
    }
}

final class LegacySessionStorageConsumer
{
    public function __construct(public readonly LegacySessionStorage $storage)
    {
    }
}

final class IntersectionTypeConsumer
{
    public function __construct(public readonly LegacyEntityRepository&RepositoryInterface $bookRepository)
    {
    }
}
