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

namespace Sylius\Resource\Tui;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Sylius\Component\Grid\Tui\FormInput;
use Sylius\Component\Grid\Tui\FormInputsInterface;
use Sylius\Component\Grid\Tui\HtmlText;
use Sylius\Resource\Context\Context;
use Sylius\Resource\Context\Option\RequestOption;
use Sylius\Resource\Context\Option\VariablesOption;
use Sylius\Resource\Metadata\Operation;
use Sylius\Resource\Metadata\StateMachineAwareOperationInterface;
use Sylius\Resource\State\FactoryInterface;
use Sylius\Resource\State\ProcessorInterface;
use Sylius\Resource\State\ProviderInterface;
use Sylius\Resource\StateMachine\OperationStateMachineInterface;
use Sylius\Resource\Symfony\Form\Factory\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormTypeInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\PropertyAccess\PropertyAccessor;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The writes of a resource outside of HTTP, through its operations: a new object from the factory of the create
 * operation, the form of the operation for its values, and its processor to write it (events included).
 *
 * @experimental
 */
final class ResourceWriter implements ResourceWriterInterface
{
    /**
     * @param class-string<FormTypeInterface> $defaultFormType the form of an operation without its own
     * @param bool $csrfProtection whether the forms have a CSRF protection, to disable: a terminal has no session
     */
    public function __construct(
        private readonly FormFactoryInterface $formFactory,
        private readonly FormInputsInterface $formInputs,
        private readonly FactoryInterface $factory,
        private readonly ProcessorInterface $processor,
        private readonly string $defaultFormType,
        private readonly RequestStack $requestStack,
        private readonly bool $csrfProtection = false,
        private readonly ?TranslatorInterface $translator = null,
        private readonly ?ProviderInterface $provider = null,
        private readonly PropertyAccessorInterface $propertyAccessor = new PropertyAccessor(),
        private readonly ?OperationStateMachineInterface $stateMachine = null,
        private readonly ?ManagerRegistry $managerRegistry = null,
    ) {
    }

    public function load(Operation $operation, mixed $item): ?object
    {
        $identifier = $operation->getResource()?->getIdentifier() ?? 'id';
        $id = is_object($item) || is_array($item) ? $this->readIdentifier($item, $identifier) : null;

        if (null === $this->provider || null === $operation->getProvider() || null === $id) {
            return is_object($item) ? $item : null;
        }

        $request = new Request(attributes: [
            '_route' => $operation->getName(),
            '_route_params' => [$identifier => $id],
            $identifier => $id,
        ]);
        $data = $this->provide($this->provider, $operation, $request, [$identifier => $id]);

        return is_object($data) ? $data : null;
    }

    public function create(Operation $operation): ?object
    {
        $request = new Request(attributes: ['_route' => $operation->getName(), '_route_params' => []]);

        return $this->withRequest($request, fn (): ?object => $this->factory->create($operation, new Context(new RequestOption($request), new VariablesOption([]))));
    }

    public function getForm(Operation $operation, ?object $data, ?array $values = null): ResourceForm
    {
        // The inputs of a form not submitted: with an empty entry in each collection open to new ones
        $emptyForm = $this->buildForm($operation, $data);
        $inputs = $this->formInputs->fromForm($emptyForm);

        if (null === $values) {
            return new ResourceForm($inputs, [], false, $data);
        }

        // A new form takes the values: its collections add the entries filled, as over HTTP
        $form = $this->buildForm($operation, $data);
        $form->submit($this->addHiddenValues($this->formInputs->toData($inputs, $values), $emptyForm->createView(), $inputs));
        $view = $form->createView();
        $submitted = $form->getData();

        return new ResourceForm($this->formInputs->fromView($view), $this->formInputs->getFormErrors($view), $form->isValid(), is_object($submitted) || is_array($submitted) ? $submitted : $data);
    }

    public function submit(Operation $operation, ?object $data, array $values): ResourceForm
    {
        $form = $this->getForm($operation, $data, $values);

        if (!$form->valid) {
            return $form;
        }

        $error = null === $form->data ? 'The form made nothing to write.' : $this->process($operation, $form->data);

        return null === $error ? $form : new ResourceForm($form->inputs, [$error], false, $form->data);
    }

    public function process(Operation $operation, object|array $data): ?string
    {
        try {
            // The processor of a transition skips the one it cannot apply: the terminal says so
            if (
                null !== $this->stateMachine &&
                $operation instanceof StateMachineAwareOperationInterface &&
                null !== $operation->getStateMachineTransition() &&
                (!is_object($data) || !$this->stateMachine->can($data, $operation, new Context()))
            ) {
                return \sprintf('The "%s" transition cannot be applied.', $operation->getStateMachineTransition());
            }

            $this->processor->process($data, $operation, new Context());
        } catch (\Throwable $exception) {
            return $this->fail($exception);
        }

        return null;
    }

    public function loadMany(Operation $operation, array $items): array
    {
        $identifier = $operation->getResource()?->getIdentifier() ?? 'id';
        $ids = [];

        foreach ($items as $item) {
            $id = is_object($item) || is_array($item) ? $this->readIdentifier($item, $identifier) : null;

            if (null !== $id) {
                $ids[] = $id;
            }
        }

        if (null === $this->provider || null === $operation->getProvider() || count($ids) !== count($items)) {
            return array_values(array_filter($items, 'is_object'));
        }

        $request = new Request(request: ['ids' => $ids], attributes: ['_route' => $operation->getName(), '_route_params' => []]);
        $request->setMethod('POST');
        $data = $this->provide($this->provider, $operation, $request, ['ids' => $ids]);

        return is_iterable($data) ? array_values(array_filter([...$data], 'is_object')) : [];
    }

    public function processMany(Operation $operation, array $data): array
    {
        try {
            // The processor of a transition skips the objects it cannot apply it to: the terminal counts them
            $applicable = $data;

            if (null !== $this->stateMachine && $operation instanceof StateMachineAwareOperationInterface && null !== $operation->getStateMachineTransition()) {
                $applicable = array_values(array_filter($data, fn (object $object): bool => $this->stateMachine->can($object, $operation, new Context())));
            }

            if ([] === $applicable) {
                return [0, null];
            }

            $this->processor->process($applicable, $operation, new Context());
        } catch (\Throwable $exception) {
            return [0, $this->fail($exception)];
        }

        return [count($applicable), null];
    }

    public function translate(string $label): string
    {
        return $this->formInputs->translate($label);
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @return object|array<array-key, mixed>|null
     */
    private function provide(ProviderInterface $provider, Operation $operation, Request $request, array $variables): object|array|null
    {
        return $this->withRequest($request, static fn (): object|array|null => $provider->provide($operation, new Context(new RequestOption($request), new VariablesOption($variables))));
    }

    /**
     * Runs the callback with this request as the current one: the expressions of the repository and factory arguments
     * read it from the stack, not from the context.
     *
     * @template T
     *
     * @param \Closure(): T $callback
     *
     * @return T
     */
    private function withRequest(Request $request, \Closure $callback): mixed
    {
        $this->requestStack->push($request);

        try {
            return $callback();
        } finally {
            $this->requestStack->pop();
        }
    }

    /**
     * The message of a write that failed. Doctrine closes its manager when the database refuses a write:
     * a new one takes its place, for the terminal to go on.
     */
    private function fail(\Throwable $exception): string
    {
        if (null !== $this->managerRegistry) {
            foreach ($this->managerRegistry->getManagers() as $name => $manager) {
                if ($manager instanceof EntityManagerInterface && !$manager->isOpen()) {
                    $this->managerRegistry->resetManager($name);
                }
            }
        }

        $message = HtmlText::toLine(null === $this->translator ? $exception->getMessage() : $this->translator->trans($exception->getMessage(), [], 'flashes'));

        return '' === $message ? $exception::class : $message;
    }

    /**
     * The data with the current values of the hidden fields, which are not inputs: a form clears the fields missing
     * from its data, and a browser sends the hidden ones back. An entry of a collection the user emptied stays out.
     *
     * @param array<array-key, mixed> $data
     * @param list<FormInput> $inputs
     *
     * @return array<array-key, mixed>
     */
    private function addHiddenValues(array $data, FormView $view, array $inputs, string $path = ''): array
    {
        $isCollection = in_array('collection', $this->getBlockPrefixes($view), true);

        foreach ($view->children as $name => $child) {
            $childPath = $path . $name;

            if (in_array('hidden', $this->getBlockPrefixes($child), true)) {
                $value = $child->vars['value'] ?? null;

                if (is_scalar($value) && '' !== (string) $value) {
                    $data[$name] = (string) $value;
                }

                continue;
            }

            $hasInputs = [] !== array_filter($inputs, static fn (FormInput $input): bool => $childPath === $input->entry);

            if ([] === $child->children || ($isCollection && !isset($data[$name]) && $hasInputs)) {
                continue;
            }

            $current = $data[$name] ?? [];

            if (is_array($current) && [] !== $values = $this->addHiddenValues($current, $child, $inputs, $childPath . '.')) {
                $data[$name] = $values;
            }
        }

        return $data;
    }

    /**
     * @return list<string>
     */
    private function getBlockPrefixes(FormView $view): array
    {
        /** @var list<string> $blockPrefixes */
        $blockPrefixes = $view->vars['block_prefixes'] ?? [];

        return $blockPrefixes;
    }

    /**
     * @param object|array<array-key, mixed> $item
     */
    private function readIdentifier(object|array $item, string $identifier): ?string
    {
        try {
            $id = $this->propertyAccessor->getValue($item, is_array($item) ? '[' . $identifier . ']' : $identifier);
        } catch (\Throwable) {
            return null;
        }

        return is_scalar($id) || $id instanceof \Stringable ? (string) $id : null;
    }

    /**
     * @return FormInterface<mixed>
     */
    private function buildForm(Operation $operation, ?object $data): FormInterface
    {
        $options = $operation->getFormOptions() ?? [];
        $groups = $operation->getValidationContext()['groups'] ?? null;

        // The groups of the form options come first, as over HTTP
        if (null !== $groups) {
            $options += ['validation_groups' => $groups];
        }

        // Without its constraints, the form still refuses the values it cannot read
        if (false === $operation->canValidate()) {
            $options['validation_groups'] = false;
        }

        if ($this->csrfProtection) {
            $options['csrf_protection'] = false;
        }

        // The form of an HTML request, with the expressions of its options evaluated
        return $this->formFactory->create(
            $operation->withFormType($operation->getFormType() ?? $this->defaultFormType)->withFormOptions($options),
            new Context(new RequestOption(new Request())),
            $data,
        );
    }
}
