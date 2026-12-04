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

namespace Sylius\Bundle\ResourceBundle\Tests\Grid\View;

use PHPUnit\Framework\TestCase;
use Sylius\Bundle\ResourceBundle\Controller\Parameters as RequestParameters;
use Sylius\Bundle\ResourceBundle\Controller\ParametersParser;
use Sylius\Bundle\ResourceBundle\Controller\RequestConfiguration;
use Sylius\Bundle\ResourceBundle\Grid\Parser\LegacyGridExpressionParser;
use Sylius\Bundle\ResourceBundle\Grid\View\ResourceGridViewFactory;
use Sylius\Bundle\ResourceBundle\Grid\View\ResourceGridViewFactoryInterface;
use Sylius\Component\Grid\Data\DataProviderInterface;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\ExpressionLanguage\ExpressionEvaluator;
use Sylius\Component\Grid\ExpressionLanguage\VariablesCollectionAggregate;
use Sylius\Component\Grid\Parameters;
use Sylius\Resource\Metadata\Metadata;
use Sylius\Resource\Metadata\MetadataInterface;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use Symfony\Component\HttpFoundation\Request;

final class ResourceGridViewFactoryTest extends TestCase
{
    private MetadataInterface $metadata;

    protected function setUp(): void
    {
        $this->metadata = Metadata::fromAliasAndConfiguration('app.order', [
            'driver' => 'doctrine/orm',
            'classes' => ['model' => 'App\\Order'],
        ]);
    }

    public function testItImplementsResourceGridViewFactoryInterface(): void
    {
        $this->assertInstanceOf(ResourceGridViewFactoryInterface::class, $this->createFactory($this->createDataProvider()));
    }

    public function testItUsesDataProviderToCreateAViewWithDataAndResolvedDefinition(): void
    {
        $parameters = new Parameters();
        $requestConfiguration = $this->createRequestConfiguration(['customerId' => 5]);
        $grid = $this->createOrderGrid(['$customerId']);
        $gridView = $this->createFactory($this->createDataProvider())->create($grid, $parameters, $this->metadata, $requestConfiguration);

        $this->assertSame($gridView->getDefinition(), $gridView->getData());
        $this->assertSame(
            ['repository' => ['method' => 'createByCustomerQueryBuilder', 'arguments' => [5]]],
            $gridView->getDefinition()->getDriverConfiguration(),
        );
        $this->assertSame($parameters, $gridView->getParameters());
        $this->assertSame($this->metadata, $gridView->getMetadata());
        $this->assertSame($requestConfiguration, $gridView->getRequestConfiguration());
    }

    public function testItEvaluatesTheExpressionsOfTheDriverConfigurationWithTheRequestValues(): void
    {
        $grid = $this->createOrderGrid(['$customerId', "@=variables['customerId'] + 1"]);

        $gridView = $this->createFactory($this->createDataProvider(), $this->createExpressionParser())
            ->create($grid, new Parameters(), $this->metadata, $this->createRequestConfiguration(['customerId' => 5]))
        ;

        $this->assertSame(
            ['repository' => ['method' => 'createByCustomerQueryBuilder', 'arguments' => [5, 6]]],
            $gridView->getDefinition()->getDriverConfiguration(),
        );
    }

    public function testItDoesNotChangeTheGivenGridSoItCanBeRenderedAgainWithOtherValues(): void
    {
        $grid = $this->createOrderGrid(['$customerId', "@=variables['customerId'] + 1"]);
        $factory = $this->createFactory($this->createDataProvider(), $this->createExpressionParser());

        $firstGridView = $factory->create($grid, new Parameters(), $this->metadata, $this->createRequestConfiguration(['customerId' => 5]));
        $secondGridView = $factory->create($grid, new Parameters(), $this->metadata, $this->createRequestConfiguration(['customerId' => 7]));

        $this->assertSame(
            ['repository' => ['method' => 'createByCustomerQueryBuilder', 'arguments' => ['$customerId', "@=variables['customerId'] + 1"]]],
            $grid->getDriverConfiguration(),
        );
        $this->assertSame([5, 6], $firstGridView->getDefinition()->getDriverConfiguration()['repository']['arguments']);
        $this->assertSame([7, 8], $secondGridView->getDefinition()->getDriverConfiguration()['repository']['arguments']);
    }

    /** @param list<mixed> $arguments */
    private function createOrderGrid(array $arguments): Grid
    {
        return Grid::fromCodeAndDriverConfiguration('app_order', 'doctrine/orm', [
            'repository' => [
                'method' => 'createByCustomerQueryBuilder',
                'arguments' => $arguments,
            ],
        ]);
    }

    /** @param array<string, mixed> $attributes */
    private function createRequestConfiguration(array $attributes): RequestConfiguration
    {
        return new RequestConfiguration($this->metadata, new Request(attributes: $attributes), new RequestParameters());
    }

    private function createFactory(DataProviderInterface $dataProvider, ?LegacyGridExpressionParser $expressionParser = null): ResourceGridViewFactory
    {
        return new ResourceGridViewFactory(
            $dataProvider,
            new ParametersParser(new Container(), new ExpressionLanguage()),
            $expressionParser,
        );
    }

    private function createExpressionParser(): LegacyGridExpressionParser
    {
        return new LegacyGridExpressionParser(new ExpressionEvaluator(new ExpressionLanguage(), new VariablesCollectionAggregate()));
    }

    /** Returns the grid it is given as data, to check which grid the view's data comes from */
    private function createDataProvider(): DataProviderInterface
    {
        return new class() implements DataProviderInterface {
            public function getData(Grid $grid, Parameters $parameters): Grid
            {
                return $grid;
            }
        };
    }
}
