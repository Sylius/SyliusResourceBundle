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
use Sylius\Bundle\ResourceBundle\Controller\ParametersParser;
use Sylius\Bundle\ResourceBundle\Grid\Parser\LegacyGridExpressionParser;
use Sylius\Bundle\ResourceBundle\Grid\View\LegacyContextualGridViewFactory;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\ExpressionLanguage\ExpressionEvaluator;
use Sylius\Component\Grid\ExpressionLanguage\VariablesCollectionAggregate;
use Sylius\Component\Grid\Parameters;
use Sylius\Resource\Grid\View\ContextualGridView;
use Sylius\Resource\Grid\View\Factory\ContextualGridViewFactoryInterface;
use Sylius\Resource\Grid\View\GridContext;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;

final class LegacyContextualGridViewFactoryTest extends TestCase
{
    public function testItResolvesTheDriverConfigurationWithTheGridContextVariables(): void
    {
        $grid = $this->createProductVariantGrid(['en_US', '$productId']);
        $parameters = new Parameters(['page' => 2]);
        $gridContext = new GridContext(section: 'admin', variables: ['productId' => 42]);

        $factory = new LegacyContextualGridViewFactory($this->createDecoratedFactory(), $this->createParametersParser());

        $this->assertInstanceOf(ContextualGridViewFactoryInterface::class, $factory);

        $gridView = $factory->create($grid, $parameters, $gridContext);

        $this->assertSame($parameters, $gridView->getParameters());
        $this->assertSame($gridContext, $gridView->getGridContext());
        $this->assertSame(
            ['repository' => ['method' => 'createQueryBuilderByProductId', 'arguments' => ['en_US', 42]]],
            $gridView->getDefinition()->getDriverConfiguration(),
        );
    }

    public function testItEvaluatesTheExpressionsOfTheDriverConfigurationWithTheGridContextVariables(): void
    {
        $grid = $this->createProductVariantGrid(['$productId', "@=variables['productId'] * 2"]);

        $factory = new LegacyContextualGridViewFactory(
            $this->createDecoratedFactory(),
            $this->createParametersParser(),
            new LegacyGridExpressionParser(new ExpressionEvaluator(new ExpressionLanguage(), new VariablesCollectionAggregate())),
        );
        $gridView = $factory->create($grid, new Parameters(), new GridContext(variables: ['productId' => 42]));

        $this->assertSame(
            ['repository' => ['method' => 'createQueryBuilderByProductId', 'arguments' => [42, 84]]],
            $gridView->getDefinition()->getDriverConfiguration(),
        );
    }

    public function testItDoesNotChangeTheGivenGridSoItCanBeRenderedAgainWithOtherVariables(): void
    {
        $grid = $this->createProductVariantGrid(['$productId']);

        $factory = new LegacyContextualGridViewFactory($this->createDecoratedFactory(), $this->createParametersParser());

        $firstGridView = $factory->create($grid, new Parameters(), new GridContext(variables: ['productId' => 42]));
        $secondGridView = $factory->create($grid, new Parameters(), new GridContext(variables: ['productId' => 7]));

        $this->assertSame(
            ['repository' => ['method' => 'createQueryBuilderByProductId', 'arguments' => ['$productId']]],
            $grid->getDriverConfiguration(),
        );
        $this->assertSame([42], $firstGridView->getDefinition()->getDriverConfiguration()['repository']['arguments']);
        $this->assertSame([7], $secondGridView->getDefinition()->getDriverConfiguration()['repository']['arguments']);
    }

    /** @param list<mixed> $arguments */
    private function createProductVariantGrid(array $arguments): Grid
    {
        return Grid::fromCodeAndDriverConfiguration('sylius_admin_product_variant', 'doctrine/orm', [
            'repository' => [
                'method' => 'createQueryBuilderByProductId',
                'arguments' => $arguments,
            ],
        ]);
    }

    private function createDecoratedFactory(): ContextualGridViewFactoryInterface
    {
        return new class() implements ContextualGridViewFactoryInterface {
            public function create(Grid $grid, Parameters $parameters, GridContext $gridContext): ContextualGridView
            {
                return new ContextualGridView([], $grid, $parameters, $gridContext);
            }
        };
    }

    private function createParametersParser(): ParametersParser
    {
        return new ParametersParser(new Container(), new ExpressionLanguage());
    }
}
