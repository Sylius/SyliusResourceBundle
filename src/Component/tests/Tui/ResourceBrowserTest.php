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

namespace Sylius\Resource\Tests\Tui;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Grid\Tui\FormInput;
use Sylius\Component\Grid\Tui\GridBrowserInterface;
use Sylius\Component\Grid\Tui\GridPage;
use Sylius\Component\Grid\Tui\GridPageLoaderInterface;
use Sylius\Component\Grid\Tui\ObjectProperties;
use Sylius\Resource\Metadata\ApplyStateMachineTransition;
use Sylius\Resource\Metadata\Create;
use Sylius\Resource\Metadata\Delete;
use Sylius\Resource\Metadata\Index;
use Sylius\Resource\Metadata\Operation;
use Sylius\Resource\Metadata\Update;
use Sylius\Resource\Tui\CrudOperations;
use Sylius\Resource\Tui\ResourceBrowser;
use Sylius\Resource\Tui\ResourceForm;
use Sylius\Resource\Tui\ResourceOperationsInterface;
use Sylius\Resource\Tui\ResourceWriterInterface;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Tui\Tui;

/**
 * The browser over a grid that lists arrays, with a writer that only records what it runs.
 */
final class ResourceBrowserTest extends TestCase
{
    /** @var list<string> */
    private array $written = [];

    protected function setUp(): void
    {
        if (!class_exists(Tui::class) || !interface_exists(GridBrowserInterface::class)) {
            self::markTestSkipped('The resource TUI needs symfony/tui and a grid with its terminal interface.');
        }
    }

    #[Test]
    public function it_deletes_a_row_that_is_an_array(): void
    {
        self::assertStringContainsString('Delete Dune? y to confirm', $this->display(['d']));
        self::assertSame([], $this->written);

        self::assertStringContainsString('Dune deleted.', $this->display(['d', 'y']));
        self::assertSame(['delete'], $this->written);
    }

    #[Test]
    public function it_applies_a_transition_at_once_even_with_the_default_form_of_the_resource(): void
    {
        self::assertStringContainsString('Dune: publish applied.', $this->display(['1']));
        self::assertSame(['publish'], $this->written);
    }

    #[Test]
    public function it_opens_the_form_of_an_update_with_a_transition_before_applying_it(): void
    {
        $display = $this->display(['2']);
        self::assertStringContainsString('Ship · Dune', $display);
        self::assertStringContainsString('Tracking code', $display);
        self::assertSame([], $this->written);

        $this->display(['2', 'A', '1', "\r"]);
        self::assertSame(['ship: A1'], $this->written);
    }

    #[Test]
    public function it_shows_the_error_of_an_operation_that_fails_and_goes_on(): void
    {
        self::assertStringContainsString('The factory failed.', $this->display(['c']));
        self::assertStringContainsString('Dune deleted.', $this->display(['c', 'd', 'y']));
    }

    /**
     * @param list<string> $keys
     */
    private function display(array $keys): string
    {
        $operations = new class() implements ResourceOperationsInterface {
            public function getAll(): array
            {
                return ['index' => new CrudOperations(
                    'app.book',
                    'Books',
                    'Book',
                    'app_book',
                    new Index(name: 'index', grid: 'app_book'),
                    new Create(name: 'create'),
                    null,
                    new Delete(name: 'delete'),
                    [
                        new ApplyStateMachineTransition(name: 'publish', formType: FormType::class, stateMachineTransition: 'publish'),
                        new Update(name: 'ship', formType: FormType::class, stateMachineTransition: 'ship'),
                    ],
                )];
            }
        };
        $loader = new class() implements GridPageLoaderInterface {
            public function getGridCodes(): array
            {
                return ['app_book'];
            }

            public function getFilterInputs(string $code, ?array $criteria = null): array
            {
                return [];
            }

            public function toCriteria(array $inputs, array $values): array
            {
                return [];
            }

            public function load(string $code, int $page = 1, ?int $limit = null, ?array $sorting = null, ?array $criteria = null): GridPage
            {
                return new GridPage($code, 'array', [['name' => 'title', 'label' => 'Title', 'sortable' => false]], [['Dune']], total: 1, items: [['id' => 1, 'title' => 'Dune']]);
            }
        };
        $writer = new class(function (string $line): void {
            $this->written[] = $line;
        }) implements ResourceWriterInterface {
            public function __construct(private readonly \Closure $onWrite)
            {
            }

            public function load(Operation $operation, mixed $item): object
            {
                return new \stdClass();
            }

            public function loadMany(Operation $operation, array $items): array
            {
                return [];
            }

            public function create(Operation $operation): ?object
            {
                throw new \RuntimeException('The factory failed.');
            }

            public function getForm(Operation $operation, ?object $data, ?array $values = null): ResourceForm
            {
                return new ResourceForm([new FormInput('code', 'Tracking code', ['code'], '', FormInput::TEXT, '')], [], false, $data);
            }

            public function submit(Operation $operation, ?object $data, array $values): ResourceForm
            {
                ($this->onWrite)($operation->getName() . ': ' . implode(',', array_map(static fn (string|array $value): string => is_array($value) ? '' : $value, $values)));

                return new ResourceForm([], [], true, $data);
            }

            public function process(Operation $operation, object|array $data): ?string
            {
                ($this->onWrite)((string) $operation->getName());

                return null;
            }

            public function processMany(Operation $operation, array $data): array
            {
                return [0, null];
            }

            public function translate(string $label): string
            {
                return $label;
            }
        };

        return (new ResourceBrowser($operations, $writer, $loader, new ObjectProperties()))->snapshot(140, 20, 'app.book', $keys);
    }
}
