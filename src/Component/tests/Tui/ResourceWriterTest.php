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
use Sylius\Component\Grid\Tui\FormInputs;
use Sylius\Resource\Context\Context;
use Sylius\Resource\Context\Option\RequestOption;
use Sylius\Resource\Context\Option\VariablesOption;
use Sylius\Resource\Exception\WriteResourceException;
use Sylius\Resource\Metadata\BulkDelete;
use Sylius\Resource\Metadata\Create;
use Sylius\Resource\Metadata\Delete;
use Sylius\Resource\Metadata\Operation;
use Sylius\Resource\Metadata\ResourceMetadata;
use Sylius\Resource\Metadata\Update;
use Sylius\Resource\State\FactoryInterface;
use Sylius\Resource\State\ProcessorInterface;
use Sylius\Resource\State\ProviderInterface;
use Sylius\Resource\Symfony\ExpressionLanguage\ArgumentParser;
use Sylius\Resource\Symfony\ExpressionLanguage\VariablesCollection;
use Sylius\Resource\Symfony\Form\Factory\FormFactory;
use Sylius\Resource\Tests\Tui\Dummy\DummyFormType;
use Sylius\Resource\Tui\ResourceWriter;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Csrf\Type\FormTypeCsrfExtension;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Csrf\CsrfTokenManager;
use Symfony\Component\Validator\Validation;

final class ResourceWriterTest extends TestCase
{
    private RequestStack $requestStack;

    private ?Context $context = null;

    /** The "id" of the current request while the provider or the factory runs */
    private mixed $currentId = null;

    private bool $hasCurrentRequest = false;

    private mixed $processed = null;

    protected function setUp(): void
    {
        if (!class_exists(FormInputs::class)) {
            self::markTestSkipped('The resource TUI needs a grid with its terminal interface.');
        }

        $this->requestStack = new RequestStack();
    }

    #[Test]
    public function it_gives_the_identifier_of_the_row_to_the_provider_as_a_request_and_as_variables(): void
    {
        $operation = (new Update(name: 'update', provider: 'app.provider'))->withResource(new ResourceMetadata(identifier: 'code'));
        $data = $this->createWriter()->load($operation, ['code' => 'dune']);

        self::assertInstanceOf(\stdClass::class, $data);
        self::assertSame('dune', $this->context?->get(RequestOption::class)?->request()->attributes->get('code'));
        self::assertSame(['code' => 'dune'], $this->context->get(VariablesOption::class)?->variables());
    }

    #[Test]
    public function it_gives_the_identifiers_of_the_rows_ticked_to_the_provider_of_a_bulk_operation(): void
    {
        $operation = new BulkDelete(name: 'bulk_delete', provider: 'app.provider');
        $this->createWriter()->loadMany($operation, [['id' => 1], ['id' => 2]]);

        self::assertSame(['1', '2'], $this->context?->get(RequestOption::class)?->request()->request->all('ids'));
        self::assertSame(['ids' => ['1', '2']], $this->context->get(VariablesOption::class)?->variables());
    }

    #[Test]
    public function it_makes_its_request_the_current_one_for_the_expressions_of_the_arguments(): void
    {
        $this->createWriter()->load(new Update(name: 'update', provider: 'app.provider'), ['id' => 42]);

        self::assertSame('42', $this->currentId);
        self::assertNull($this->requestStack->getCurrentRequest());

        $this->hasCurrentRequest = false;
        $this->createWriter()->create(new Create(name: 'create'));

        self::assertTrue($this->hasCurrentRequest);
        self::assertNull($this->requestStack->getCurrentRequest());
    }

    #[Test]
    public function it_works_on_the_object_of_the_row_without_a_provider(): void
    {
        $item = (object) ['id' => 1];

        self::assertSame($item, $this->createWriter()->load(new Update(name: 'update'), $item));
        self::assertNull($this->context);
    }

    #[Test]
    public function it_uses_the_default_form_type_for_an_operation_without_its_own(): void
    {
        $form = $this->createWriter()->submit(new Create(name: 'create'), new \stdClass(), []);

        self::assertTrue($form->valid);
        self::assertSame([], $form->inputs);
    }

    #[Test]
    public function it_disables_the_csrf_protection_when_there_is_one(): void
    {
        $form = $this->createWriter(csrfProtection: true)->submit(new Create(name: 'create'), new \stdClass(), []);

        self::assertSame([], $form->errors);
        self::assertTrue($form->valid);
    }

    #[Test]
    public function it_evaluates_the_expressions_of_the_form_options(): void
    {
        $operation = new Create(name: 'create', formType: DummyFormType::class, formOptions: ['title_label' => '@="The " ~ "title"']);

        self::assertSame('The title', $this->createWriter()->getForm($operation, null)->inputs[0]->groupLabel);
    }

    #[Test]
    public function it_keeps_the_values_of_the_hidden_fields(): void
    {
        $data = (object) [
            'title' => 'Dune',
            'position' => '3',
            'details' => ['token' => 'abc', 'note' => 'Old'],
            'lines' => [['name' => 'First', 'code' => 'one'], ['name' => 'Second', 'code' => 'two']],
        ];
        $operation = new Update(name: 'update', formType: DummyFormType::class, formOptions: ['data_class' => \stdClass::class]);

        $form = $this->createWriter()->submit($operation, $data, ['title' => 'Emma', 'lines.0.name' => '']);

        self::assertTrue($form->valid);
        self::assertSame($data, $this->processed);
        self::assertSame('Emma', $data->title);
        self::assertSame('3', $data->position);
        self::assertSame('abc', $data->details['token']);
        self::assertSame('Old', $data->details['note']);
        // The entry the user emptied is removed: its hidden field does not keep it
        self::assertSame([['name' => 'Second', 'code' => 'two']], array_values($data->lines));
    }

    #[Test]
    public function it_writes_the_array_of_a_form_without_a_data_class(): void
    {
        $form = $this->createWriter()->submit(new Create(name: 'create', formType: DummyFormType::class), null, ['title' => 'Emma']);

        self::assertTrue($form->valid);
        self::assertIsArray($this->processed);
        self::assertSame('Emma', $this->processed['title']);
    }

    #[Test]
    public function it_refuses_a_form_that_made_nothing_to_write(): void
    {
        $operation = new Create(name: 'create', formType: DummyFormType::class, formOptions: ['empty_data' => '@=null']);
        $form = $this->createWriter()->submit($operation, null, []);

        self::assertFalse($form->valid);
        self::assertSame(['The form made nothing to write.'], $form->errors);
        self::assertNull($this->processed);
    }

    #[Test]
    public function it_validates_with_the_groups_of_the_form_options_first(): void
    {
        $operation = new Create(name: 'create', formType: DummyFormType::class, validationContext: ['groups' => ['strict']]);

        self::assertFalse($this->createWriter()->submit($operation, null, [])->valid);
        self::assertTrue($this->createWriter()->submit($operation->withFormOptions(['validation_groups' => ['draft']]), null, [])->valid);
    }

    #[Test]
    public function it_does_not_validate_an_operation_that_disables_the_validation(): void
    {
        $operation = new Create(name: 'create', validate: false, formType: DummyFormType::class, validationContext: ['groups' => ['strict']]);

        self::assertTrue($this->createWriter()->submit($operation, null, [])->valid);
    }

    #[Test]
    public function it_returns_the_error_of_a_processor_without_its_control_characters(): void
    {
        $writer = $this->createWriter(new WriteResourceException(message: "Refused \e[31m\nnow"));

        self::assertSame('Refused [31m now', $writer->process(new Delete(name: 'delete'), new \stdClass()));
    }

    #[Test]
    public function it_returns_the_error_of_a_write_that_fails_unexpectedly(): void
    {
        $writer = $this->createWriter(new \LogicException());

        self::assertSame(\LogicException::class, $writer->process(new Delete(name: 'delete'), new \stdClass()));
        self::assertSame([0, \LogicException::class], $writer->processMany(new BulkDelete(name: 'bulk_delete'), [new \stdClass()]));
    }

    private function createWriter(?\Throwable $error = null, bool $csrfProtection = false): ResourceWriter
    {
        $factory = new class(function (): void {
            $this->hasCurrentRequest = null !== $this->requestStack->getCurrentRequest();
        }) implements FactoryInterface {
            public function __construct(private readonly \Closure $onCreate)
            {
            }

            public function create(Operation $operation, Context $context): object
            {
                ($this->onCreate)();

                return new \stdClass();
            }
        };
        $processor = new class(function (mixed $data) use ($error): void {
            if (null !== $error) {
                throw $error;
            }

            $this->processed = $data;
        }) implements ProcessorInterface {
            public function __construct(private readonly \Closure $onProcess)
            {
            }

            public function process(mixed $data, Operation $operation, Context $context): mixed
            {
                ($this->onProcess)($data);

                return $data;
            }
        };
        $provider = new class(function (Context $context): void {
            $this->context = $context;
            $this->currentId = $this->requestStack->getCurrentRequest()?->attributes->get('id');
        }) implements ProviderInterface {
            public function __construct(private readonly \Closure $onProvide)
            {
            }

            public function provide(Operation $operation, Context $context): object
            {
                ($this->onProvide)($context);

                return new \stdClass();
            }
        };

        $formFactory = Forms::createFormFactoryBuilder()->addExtension(new ValidatorExtension(Validation::createValidator()));

        // Without it, as in an application with the protection disabled, the forms have no "csrf_protection" option
        if ($csrfProtection) {
            $formFactory->addTypeExtension(new FormTypeCsrfExtension(new CsrfTokenManager()));
        }

        return new ResourceWriter(
            new FormFactory($formFactory->getFormFactory(), new ArgumentParser(new ExpressionLanguage(), new VariablesCollection([]))),
            new FormInputs(),
            $factory,
            $processor,
            FormType::class,
            $this->requestStack,
            $csrfProtection,
            provider: $provider,
        );
    }
}
