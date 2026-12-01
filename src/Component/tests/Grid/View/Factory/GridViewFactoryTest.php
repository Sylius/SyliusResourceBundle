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

namespace Sylius\Resource\Tests\Grid\View\Factory;

use PHPUnit\Framework\TestCase;
use Sylius\Component\Grid\Data\DataProviderInterface;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Parameters;
use Sylius\Resource\Context\Context;
use Sylius\Resource\Context\Option\MetadataOption;
use Sylius\Resource\Context\Option\OperationOption;
use Sylius\Resource\Context\Option\RequestOption;
use Sylius\Resource\Context\Option\VariablesOption;
use Sylius\Resource\Grid\View\ContextualGridView;
use Sylius\Resource\Grid\View\Factory\GridViewFactory;
use Sylius\Resource\Metadata\Index;
use Sylius\Resource\Metadata\Metadata;
use Symfony\Component\HttpFoundation\Request;

final class GridViewFactoryTest extends TestCase
{
    public function testItCreatesAGridViewWithItsContext(): void
    {
        $grid = Grid::fromCodeAndDriverConfiguration('app_book', 'doctrine/orm', []);
        $parameters = new Parameters(['page' => 2]);
        $metadata = Metadata::fromAliasAndConfiguration('app.book', ['driver' => 'doctrine/orm']);
        $operation = new Index(grid: 'app_book');
        $context = new Context(new VariablesOption(['authorId' => 42]), new MetadataOption($metadata), new OperationOption($operation));

        $gridView = (new GridViewFactory($this->createDataProvider()))->create($grid, $context, $parameters, []);

        $this->assertInstanceOf(ContextualGridView::class, $gridView);
        $this->assertSame(['app_book' => ['page' => 2]], $gridView->getData());
        $this->assertSame($grid, $gridView->getDefinition());
        $this->assertSame($parameters, $gridView->getParameters());

        $gridContext = $gridView->getGridContext();
        $this->assertSame($metadata, $gridContext->getMetadata());
        $this->assertSame($operation, $gridContext->getOperation());
        $this->assertSame($context, $gridContext->getContext());
        $this->assertSame(['authorId' => 42], $gridContext->getVariables());
    }

    public function testItFallsBackOnTheRouteParametersOfTheRequest(): void
    {
        $grid = Grid::fromCodeAndDriverConfiguration('app_book', 'doctrine/orm', []);
        $request = new Request(
            query: ['page' => 2, 'author' => 'query'],
            attributes: ['_route' => 'app_admin_book_index', '_route_params' => ['author' => 'tolkien', '_sylius' => []], '_controller' => 'foo'],
        );

        $gridView = (new GridViewFactory($this->createDataProvider()))->create($grid, new Context(new RequestOption($request)), new Parameters(), []);

        // The query holds the grid parameters, not the variables of the page
        $this->assertSame(['author' => 'tolkien'], $gridView->getGridContext()->getVariables());
    }

    public function testItCreatesAGridViewWithoutRequest(): void
    {
        $grid = Grid::fromCodeAndDriverConfiguration('app_book', 'doctrine/orm', []);

        $gridView = (new GridViewFactory($this->createDataProvider()))->create($grid, new Context(), new Parameters(), []);

        $this->assertInstanceOf(ContextualGridView::class, $gridView);
        $this->assertSame([], $gridView->getGridContext()->getVariables());
    }

    private function createDataProvider(): DataProviderInterface
    {
        return new class() implements DataProviderInterface {
            public function getData(Grid $grid, Parameters $parameters): array
            {
                return [$grid->getCode() => $parameters->all()];
            }
        };
    }
}
