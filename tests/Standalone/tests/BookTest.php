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

namespace Standalone\Tests;

use Composer\InstalledVersions;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Standalone\Entity\Book;
use Sylius\Resource\Symfony\DependencyInjection\Configuration;
use Sylius\Resource\Symfony\DependencyInjection\SyliusResourceExtension;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;

final class BookTest extends WebTestCase
{
    private KernelBrowser $client;

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->entityManager = self::getContainer()->get('doctrine.orm.entity_manager');

        $schemaTool = new SchemaTool($this->entityManager);
        $schemaTool->dropDatabase();
        $schemaTool->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());
    }

    #[Test]
    public function it_runs_without_the_bundle_package(): void
    {
        self::assertFalse(InstalledVersions::isInstalled('sylius/resource-bundle'));
        self::assertFalse(self::getContainer()->has('app.controller.book'));
    }

    #[Test]
    public function it_does_not_accept_the_controllers_of_the_former_system(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('composer require sylius/resource-bundle');

        (new Processor())->processConfiguration(new Configuration(), [[
            'resources' => ['app.book' => ['classes' => ['model' => Book::class, 'controller' => 'App\\BookController']]],
        ]]);
    }

    #[Test]
    #[TestWith([['drivers' => ['doctrine/mongodb-odm']]])]
    #[TestWith([['resources' => ['app.book' => ['driver' => 'doctrine/mongodb-odm', 'classes' => ['model' => Book::class]]]]])]
    public function it_does_not_accept_the_drivers_of_the_former_system(array $config): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('composer require sylius/resource-bundle');

        (new SyliusResourceExtension())->load([$config], new ContainerBuilder(new ParameterBag([
            'kernel.bundles' => [],
            'kernel.bundles_metadata' => [],
            'kernel.debug' => true,
            'kernel.project_dir' => __DIR__,
        ])));
    }

    /** @param array<string, string> $arguments */
    #[Test]
    #[TestWith(['lint:container'])]
    #[TestWith(['debug:router'])]
    #[TestWith(['sylius:debug:resource', ['resource' => 'app.book']])]
    public function it_runs_the_commands(string $command, array $arguments = []): void
    {
        self::assertNotNull(self::$kernel);
        $tester = new CommandTester((new Application(self::$kernel))->find($command));

        self::assertSame(0, $tester->execute($arguments), $tester->getDisplay());
    }

    #[Test]
    public function it_browses_the_books_with_a_grid(): void
    {
        $this->createBook('Shining');

        $this->client->request('GET', '/books');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('li', 'Shining');
    }

    #[Test]
    public function it_browses_the_books_without_grid(): void
    {
        $this->createBook('Shining');

        $this->client->request('GET', '/books/list');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('li', 'Shining');
    }

    #[Test]
    public function it_shows_a_book(): void
    {
        $this->client->request('GET', '/books/' . $this->createBook('Shining')->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('h1', 'Shining');
    }

    #[Test]
    public function it_creates_a_book(): void
    {
        $this->client->request('GET', '/books/new');
        self::assertResponseIsSuccessful();

        $this->client->submitForm('Save', ['sylius_resource[title]' => 'Shining']);

        self::assertResponseRedirects();
        self::assertNotNull($this->entityManager->getRepository(Book::class)->findOneBy(['title' => 'Shining']));
    }

    #[Test]
    public function it_does_not_create_an_invalid_book(): void
    {
        $this->client->request('GET', '/books/new');
        $this->client->submitForm('Save', ['sylius_resource[title]' => '']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(0, $this->entityManager->getRepository(Book::class)->count([]));
    }

    #[Test]
    public function it_updates_a_book(): void
    {
        $this->client->request('GET', '/books/' . $this->createBook('Shining')->getId() . '/edit');
        self::assertResponseIsSuccessful();

        $this->client->submitForm('Save', ['sylius_resource[title]' => 'Carrie']);

        self::assertResponseRedirects();
        self::assertNotNull($this->entityManager->getRepository(Book::class)->findOneBy(['title' => 'Carrie']));
    }

    #[Test]
    public function it_deletes_a_book(): void
    {
        $this->client->request('DELETE', '/books/' . $this->createBook('Shining')->getId() . '/delete');

        self::assertResponseRedirects();
        self::assertSame(0, $this->entityManager->getRepository(Book::class)->count([]));
    }

    private function createBook(string $title): Book
    {
        $book = new Book();
        $book->title = $title;
        $this->entityManager->persist($book);
        $this->entityManager->flush();

        return $book;
    }
}
