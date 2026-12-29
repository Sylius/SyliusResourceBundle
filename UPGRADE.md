## UPGRADE FOR `1.15.x`

### FROM `1.14.x` to `1.15.x`

#### Bundle namespace

The classes of the bundle have moved into the component, in the `Sylius\Resource` namespace:

| Before                                                             | After                                                 |
|--------------------------------------------------------------------|-------------------------------------------------------|
| `Sylius\Bundle\ResourceBundle\AbstractResourceBundle`              | `Sylius\Resource\Symfony\AbstractResourceBundle`      |
| `Sylius\Bundle\ResourceBundle\ResourceBundleInterface`             | `Sylius\Resource\Symfony\ResourceBundleInterface`     |
| `Sylius\Bundle\ResourceBundle\SyliusResourceBundle`                | `Sylius\Resource\Symfony\SyliusResourceBundle`        |
| `Sylius\Bundle\ResourceBundle\Command\*`                           | `Sylius\Resource\Symfony\Command\*`                   |
| `Sylius\Bundle\ResourceBundle\DependencyInjection\*`               | `Sylius\Resource\Symfony\DependencyInjection\*`       |
| `Sylius\Bundle\ResourceBundle\Form\*`                              | `Sylius\Resource\Symfony\Form\*`                      |
| `Sylius\Bundle\ResourceBundle\Validator\*`                         | `Sylius\Resource\Symfony\Validator\*`                 |
| `Sylius\Bundle\ResourceBundle\Doctrine\ORM\*`                      | `Sylius\Resource\Doctrine\ORM\*`                      |
| `Sylius\Bundle\ResourceBundle\Doctrine\ResourceMappingDriverChain` | `Sylius\Resource\Doctrine\ResourceMappingDriverChain` |
| `Sylius\Bundle\ResourceBundle\EventListener\AbstractDoctrineListener` | `Sylius\Resource\Doctrine\EventListener\AbstractDoctrineListener` |
| `Sylius\Bundle\ResourceBundle\EventListener\ORM*`                  | `Sylius\Resource\Doctrine\ORM\EventListener\ORM*`     |
| `Sylius\Bundle\ResourceBundle\ExpressionLanguage\*`                | `Sylius\Resource\Symfony\ExpressionLanguage\*`        |
| `Sylius\Bundle\ResourceBundle\Grid\ExpressionLanguage\*`           | `Sylius\Resource\Grid\ExpressionLanguage\*`           |
| `Sylius\Bundle\ResourceBundle\Storage\*`                           | `Sylius\Resource\Storage\*`                           |

The previous names of the classes are kept as aliases until 2.0, so most applications do not need any change:

- the bundle can still be registered as `Sylius\Bundle\ResourceBundle\SyliusResourceBundle` in `config/bundles.php`;
- the service ids named after one of these classes are kept as deprecated aliases: overriding or decorating them still works;
- the repositories are still autowired by argument name with the previous types, such as `Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository $bookRepository`;
- `Sylius\Bundle\ResourceBundle\Doctrine\ResourceMappingDriverChain` still is the id of its service: keep using it to override the service until 2.0, decorating works with both names;
- the constraint validators registered with the previous names still apply;
- the form type extensions still apply when `getExtendedTypes()` returns the previous names,
  after the ones that return the new names, whatever their priorities.

The former system stays in the `Sylius\Bundle\ResourceBundle` namespace: the `ResourceController` and its services, `Routing\*`, `Grid\*` (except `Grid\ExpressionLanguage\*`),
the Doctrine ODM and PHPCR support, and the compiler passes dedicated to them. Its services are configured in `src/Bundle/config`.

Some code compares class names, which aliases do not resolve. Check yours if it looks for `Sylius\Bundle\ResourceBundle\SyliusResourceBundle`
in the values of the `kernel.bundles` parameter: use the `SyliusResourceBundle` key instead.

The form component also matches the types by name in the unit tests that extend `TypeTestCase`, where the container does not register the previous names.
If such a test preloads `ResourceAutocompleteChoiceType`, or another type that has constructor arguments, use the new class name in the test and in the types it covers,
or wrap the preloaded extension.

The resources of the bundle have moved from `src/Bundle/Resources` to `src/Component`, in the `config`, `templates` and `translations` directories.
The `@SyliusResource` Twig namespace has not changed, but update your application if it imports a file of the bundle,
such as `@SyliusResourceBundle/Resources/config/services.php`: use `@SyliusResourceBundle/config/services.php`.
The services of the former system have moved to `src/Bundle/config`, which this notation does not reach:
import them with their path, such as `%kernel.project_dir%/vendor/sylius/resource-bundle/src/Bundle/config/routing.php`.

#### Using sylius/resource without the bundle package

The new system, based on the operations, now works with the `sylius/resource` package only:

```bash
composer require sylius/resource
```

```php
// config/bundles.php
return [
    // ...
    Sylius\Resource\Symfony\SyliusResourceBundle::class => ['all' => true],
];
```

The former system is only registered when `sylius/resource-bundle` is installed. Without it:

- the `Sylius\Bundle\ResourceBundle` namespace is not available: use the new names of the classes, such as `Sylius\Resource\Symfony\SyliusResourceBundle`;
- there are no `app.controller.book` services, and configuring the `controller` class of a resource is an error;
- the `sylius.resource`, `sylius.resource_api`, `#[SyliusRoute]` and `#[SyliusCrudRoutes]` routes are not available: use the operations;
- the grids use the renderers of `sylius/grid-bundle`, which do not parse the former expressions of the action options, such as `resource.id`;
- the Doctrine MongoDB and PHPCR drivers are not available;
- the `authorization_checker` option has no effect.

#### Service ids

The bundle's service ids now have aliases prefixed with `sylius_resource.`, the bundle's alias, instead of `sylius.`.
The current ids still are the services' ids, so no changes are required.
The new aliases will become the services' ids in the next major version, and the current ids will be removed.

We recommend referencing the new aliases. To decorate or override one of these services, keep targeting the current id until then:
decorating a new alias only replaces the alias, so the services that inject the current id would not use your decorator.

Services generated for each resource (e.g. `app.repository.book`) are not concerned.

| Current ID                                                           | New alias                                                                     |
|----------------------------------------------------------------------|-------------------------------------------------------------------------------|
| `sylius.cache.metadata.resource_class_list`                          | `sylius_resource.cache.metadata.resource_class_list`                          |
| `sylius.cache.metadata.resource_collection`                          | `sylius_resource.cache.metadata.resource_collection`                          |
| `sylius.console.command.resource_debug`                              | `sylius_resource.console.command.resource_debug`                              |
| `sylius.context.initiator.legacy_request_context`                    | `sylius_resource.context.initiator.legacy_request_context`                    |
| `sylius.context.initiator.request_context`                           | `sylius_resource.context.initiator.request_context`                           |
| `sylius.custom_bulk_action_grid_renderer.twig`                       | `sylius_resource.custom_bulk_action_grid_renderer.twig`                       |
| `sylius.custom_grid_renderer.twig`                                   | `sylius_resource.custom_grid_renderer.twig`                                   |
| `sylius.dispatcher.operation`                                        | `sylius_resource.dispatcher.operation`                                        |
| `sylius.doctrine.orm.container_repository_factory`                   | `sylius_resource.doctrine.orm.container_repository_factory`                   |
| `sylius.event_handler.operation`                                     | `sylius_resource.event_handler.operation`                                     |
| `sylius.event_subscriber.orm_mapped_super_class`                     | `sylius_resource.event_subscriber.orm_mapped_super_class`                     |
| `sylius.event_subscriber.orm_repository_class`                       | `sylius_resource.event_subscriber.orm_repository_class`                       |
| `sylius.expression_language`                                         | `sylius_resource.expression_language`                                         |
| `sylius.expression_language.argument_parser.factory`                 | `sylius_resource.expression_language.argument_parser.factory`                 |
| `sylius.expression_language.argument_parser.form`                    | `sylius_resource.expression_language.argument_parser.form`                    |
| `sylius.expression_language.argument_parser.metadata`                | `sylius_resource.expression_language.argument_parser.metadata`                |
| `sylius.expression_language.argument_parser.repository`              | `sylius_resource.expression_language.argument_parser.repository`              |
| `sylius.expression_language.argument_parser.routing`                 | `sylius_resource.expression_language.argument_parser.routing`                 |
| `sylius.expression_language.providers.throw_not_found_on_null`       | `sylius_resource.expression_language.providers.throw_not_found_on_null`       |
| `sylius.expression_language.variables.request`                       | `sylius_resource.expression_language.variables.request`                       |
| `sylius.expression_language.variables.sylius_repositories`           | `sylius_resource.expression_language.variables.sylius_repositories`           |
| `sylius.expression_language.variables.token`                         | `sylius_resource.expression_language.variables.token`                         |
| `sylius.expression_language.variables_collection.factory`            | `sylius_resource.expression_language.variables_collection.factory`            |
| `sylius.expression_language.variables_collection.form`               | `sylius_resource.expression_language.variables_collection.form`               |
| `sylius.expression_language.variables_collection.grid`               | `sylius_resource.expression_language.variables_collection.grid`               |
| `sylius.expression_language.variables_collection.metadata`           | `sylius_resource.expression_language.variables_collection.metadata`           |
| `sylius.expression_language.variables_collection.repository`         | `sylius_resource.expression_language.variables_collection.repository`         |
| `sylius.expression_language.variables_collection.routing`            | `sylius_resource.expression_language.variables_collection.routing`            |
| `sylius.expression_language.vars_resolver.metadata`                  | `sylius_resource.expression_language.vars_resolver.metadata`                  |
| `sylius.form.extension.type.collection`                              | `sylius_resource.form.extension.type.collection`                              |
| `sylius.form.factory`                                                | `sylius_resource.form.factory`                                                |
| `sylius.form.type.default`                                           | `sylius_resource.form.type.default`                                           |
| `sylius.form.type.resource_autocomplete_choice`                      | `sylius_resource.form.type.resource_autocomplete_choice`                      |
| `sylius.form.type.resource_translations`                             | `sylius_resource.form.type.resource_translations`                             |
| `sylius.form.type_extension.form.request_handler`                    | `sylius_resource.form.type_extension.form.request_handler`                    |
| `sylius.form_builder.default`                                        | `sylius_resource.form_builder.default`                                        |
| `sylius.grid.contextual_view_factory`                                | `sylius_resource.grid.contextual_view_factory`                                |
| `sylius.grid.contextual_view_factory.legacy`                         | `sylius_resource.grid.contextual_view_factory.legacy`                         |
| `sylius.grid.resource_view_factory`                                  | `sylius_resource.grid.resource_view_factory`                                  |
| `sylius.grid.view_factory.legacy`                                    | `sylius_resource.grid.view_factory.legacy`                                    |
| `sylius.grid.view_factory.resource`                                  | `sylius_resource.grid.view_factory.resource`                                  |
| `sylius.grid_options_parser`                                         | `sylius_resource.grid_options_parser`                                         |
| `sylius.headers_initiator.api`                                       | `sylius_resource.headers_initiator.api`                                       |
| `sylius.helper.flash`                                                | `sylius_resource.helper.flash`                                                |
| `sylius.listener.add_format`                                         | `sylius_resource.listener.add_format`                                         |
| `sylius.listener.exception.validation`                               | `sylius_resource.listener.exception.validation`                               |
| `sylius.main_controller`                                             | `sylius_resource.main_controller`                                             |
| `sylius.metadata.expression_language`                                | `sylius_resource.metadata.expression_language`                                |
| `sylius.metadata.inflector`                                          | `sylius_resource.metadata.inflector`                                          |
| `sylius.metadata.mutator_collection.operation`                       | `sylius_resource.metadata.mutator_collection.operation`                       |
| `sylius.metadata.mutator_collection.resource`                        | `sylius_resource.metadata.mutator_collection.resource`                        |
| `sylius.metadata.path_segment_name_generator.dash`                   | `sylius_resource.metadata.path_segment_name_generator.dash`                   |
| `sylius.metadata.path_segment_name_generator.underscore`             | `sylius_resource.metadata.path_segment_name_generator.underscore`             |
| `sylius.metadata.resource.metadata_collection_factory.mutator`       | `sylius_resource.metadata.resource.metadata_collection_factory.mutator`       |
| `sylius.metadata.resource_class_list.cached`                         | `sylius_resource.metadata.resource_class_list.cached`                         |
| `sylius.metadata.resource_class_list.factory`                        | `sylius_resource.metadata.resource_class_list.factory`                        |
| `sylius.metadata.resource_class_list.factory.attributes`             | `sylius_resource.metadata.resource_class_list.factory.attributes`             |
| `sylius.metadata.resource_class_list.factory.php_file`               | `sylius_resource.metadata.resource_class_list.factory.php_file`               |
| `sylius.metadata.resource_extractor.php_file`                        | `sylius_resource.metadata.resource_extractor.php_file`                        |
| `sylius.negotiator`                                                  | `sylius_resource.negotiator`                                                  |
| `sylius.path_segment_name_generator`                                 | `sylius_resource.path_segment_name_generator`                                 |
| `sylius.random_generator`                                            | `sylius_resource.random_generator`                                            |
| `sylius.registry.form_builder`                                       | `sylius_resource.registry.form_builder`                                       |
| `sylius.registry.resource_repository`                                | `sylius_resource.registry.resource_repository`                                |
| `sylius.repository.expression_language`                              | `sylius_resource.repository.expression_language`                              |
| `sylius.repository_argument_resolver.request`                        | `sylius_resource.repository_argument_resolver.request`                        |
| `sylius.resource.grid.expression_variables`                          | `sylius_resource.grid.expression_variables`                                   |
| `sylius.resource.grid.legacy_expression_parser`                      | `sylius_resource.grid.legacy_expression_parser`                               |
| `sylius.resource_controller.authorization_checker`                   | `sylius_resource.controller.authorization_checker`                            |
| `sylius.resource_controller.authorization_checker.disabled`          | `sylius_resource.controller.authorization_checker.disabled`                   |
| `sylius.resource_controller.event_dispatcher`                        | `sylius_resource.controller.event_dispatcher`                                 |
| `sylius.resource_controller.flash_helper`                            | `sylius_resource.controller.flash_helper`                                     |
| `sylius.resource_controller.form_factory`                            | `sylius_resource.controller.form_factory`                                     |
| `sylius.resource_controller.new_resource_factory`                    | `sylius_resource.controller.new_resource_factory`                             |
| `sylius.resource_controller.pagerfanta_representation_factory`       | `sylius_resource.controller.pagerfanta_representation_factory`                |
| `sylius.resource_controller.parameters_parser`                       | `sylius_resource.controller.parameters_parser`                                |
| `sylius.resource_controller.redirect_handler`                        | `sylius_resource.controller.redirect_handler`                                 |
| `sylius.resource_controller.request_configuration_factory`           | `sylius_resource.controller.request_configuration_factory`                    |
| `sylius.resource_controller.resource_delete_handler`                 | `sylius_resource.controller.resource_delete_handler`                          |
| `sylius.resource_controller.resource_update_handler`                 | `sylius_resource.controller.resource_update_handler`                          |
| `sylius.resource_controller.resources_collection_provider`           | `sylius_resource.controller.resources_collection_provider`                    |
| `sylius.resource_controller.resources_resolver`                      | `sylius_resource.controller.resources_resolver`                               |
| `sylius.resource_controller.resources_resolver.grid_aware`           | `sylius_resource.controller.resources_resolver.grid_aware`                    |
| `sylius.resource_controller.single_resource_provider`                | `sylius_resource.controller.single_resource_provider`                         |
| `sylius.resource_controller.state_machine`                           | `sylius_resource.controller.state_machine`                                    |
| `sylius.resource_controller.state_machine.symfony`                   | `sylius_resource.controller.state_machine.symfony`                            |
| `sylius.resource_controller.state_machine.winzou`                    | `sylius_resource.controller.state_machine.winzou`                             |
| `sylius.resource_controller.view_handler`                            | `sylius_resource.controller.view_handler`                                     |
| `sylius.resource_factory.expression_language`                        | `sylius_resource.factory.expression_language`                                 |
| `sylius.resource_metadata_collection.factory`                        | `sylius_resource.metadata_collection.factory`                                 |
| `sylius.resource_metadata_collection.factory.attributes`             | `sylius_resource.metadata_collection.factory.attributes`                      |
| `sylius.resource_metadata_collection.factory.cached`                 | `sylius_resource.metadata_collection.factory.cached`                          |
| `sylius.resource_metadata_collection.factory.doctrine`               | `sylius_resource.metadata_collection.factory.doctrine`                        |
| `sylius.resource_metadata_collection.factory.event_short_name`       | `sylius_resource.metadata_collection.factory.event_short_name`                |
| `sylius.resource_metadata_collection.factory.php_file`               | `sylius_resource.metadata_collection.factory.php_file`                        |
| `sylius.resource_metadata_collection.factory.plural_name`            | `sylius_resource.metadata_collection.factory.plural_name`                     |
| `sylius.resource_metadata_collection.factory.provider`               | `sylius_resource.metadata_collection.factory.provider`                        |
| `sylius.resource_metadata_collection.factory.redirect`               | `sylius_resource.metadata_collection.factory.redirect`                        |
| `sylius.resource_metadata_collection.factory.resource_factory`       | `sylius_resource.metadata_collection.factory.resource_factory`                |
| `sylius.resource_metadata_collection.factory.state_machine`          | `sylius_resource.metadata_collection.factory.state_machine`                   |
| `sylius.resource_metadata_collection.factory.templates_dir`          | `sylius_resource.metadata_collection.factory.templates_dir`                   |
| `sylius.resource_metadata_collection.factory.vars`                   | `sylius_resource.metadata_collection.factory.vars`                            |
| `sylius.resource_metadata_operation.initiator.http_operation`        | `sylius_resource.metadata_operation.initiator.http_operation`                 |
| `sylius.resource_registry`                                           | `sylius_resource.registry`                                                    |
| `sylius.routing.expression_language`                                 | `sylius_resource.routing.expression_language`                                 |
| `sylius.routing.factory.operation_route`                             | `sylius_resource.routing.factory.operation_route`                             |
| `sylius.routing.factory.operation_route_name_factory`                | `sylius_resource.routing.factory.operation_route_name_factory`                |
| `sylius.routing.factory.operation_route_path_factory`                | `sylius_resource.routing.factory.operation_route_path_factory`                |
| `sylius.routing.factory.operation_route_path_factory.bulk_operation` | `sylius_resource.routing.factory.operation_route_path_factory.bulk_operation` |
| `sylius.routing.factory.operation_route_path_factory.collection`     | `sylius_resource.routing.factory.operation_route_path_factory.collection`     |
| `sylius.routing.factory.operation_route_path_factory.create`         | `sylius_resource.routing.factory.operation_route_path_factory.create`         |
| `sylius.routing.factory.operation_route_path_factory.default`        | `sylius_resource.routing.factory.operation_route_path_factory.default`        |
| `sylius.routing.factory.operation_route_path_factory.delete`         | `sylius_resource.routing.factory.operation_route_path_factory.delete`         |
| `sylius.routing.factory.operation_route_path_factory.show`           | `sylius_resource.routing.factory.operation_route_path_factory.show`           |
| `sylius.routing.factory.operation_route_path_factory.update`         | `sylius_resource.routing.factory.operation_route_path_factory.update`         |
| `sylius.routing.factory.route_attributes`                            | `sylius_resource.routing.factory.route_attributes`                            |
| `sylius.routing.loader.crud_routes_attributes`                       | `sylius_resource.routing.loader.crud_routes_attributes`                       |
| `sylius.routing.redirect_handler`                                    | `sylius_resource.routing.redirect_handler`                                    |
| `sylius.routing.resource.route_collection_factory`                   | `sylius_resource.routing.resource.route_collection_factory`                   |
| `sylius.security.operation_access_checker`                           | `sylius_resource.security.operation_access_checker`                           |
| `sylius.state_factory`                                               | `sylius_resource.state_factory`                                               |
| `sylius.state_machine.operation`                                     | `sylius_resource.state_machine.operation`                                     |
| `sylius.state_machine.operation.default`                             | `sylius_resource.state_machine.operation.default`                             |
| `sylius.state_machine.operation.symfony`                             | `sylius_resource.state_machine.operation.symfony`                             |
| `sylius.state_machine.operation.winzou`                              | `sylius_resource.state_machine.operation.winzou`                              |
| `sylius.state_processor.bulk_aware`                                  | `sylius_resource.state_processor.bulk_aware`                                  |
| `sylius.state_processor.dispatch_post_write_event`                   | `sylius_resource.state_processor.dispatch_post_write_event`                   |
| `sylius.state_processor.dispatch_pre_write_event`                    | `sylius_resource.state_processor.dispatch_pre_write_event`                    |
| `sylius.state_processor.flash`                                       | `sylius_resource.state_processor.flash`                                       |
| `sylius.state_processor.locator`                                     | `sylius_resource.state_processor.locator`                                     |
| `sylius.state_processor.main`                                        | `sylius_resource.state_processor.main`                                        |
| `sylius.state_processor.respond`                                     | `sylius_resource.state_processor.respond`                                     |
| `sylius.state_processor.serialize`                                   | `sylius_resource.state_processor.serialize`                                   |
| `sylius.state_processor.write`                                       | `sylius_resource.state_processor.write`                                       |
| `sylius.state_provider.deserialize`                                  | `sylius_resource.state_provider.deserialize`                                  |
| `sylius.state_provider.dispatch_post_read_event`                     | `sylius_resource.state_provider.dispatch_post_read_event`                     |
| `sylius.state_provider.factory`                                      | `sylius_resource.state_provider.factory`                                      |
| `sylius.state_provider.form`                                         | `sylius_resource.state_provider.form`                                         |
| `sylius.state_provider.locator`                                      | `sylius_resource.state_provider.locator`                                      |
| `sylius.state_provider.main`                                         | `sylius_resource.state_provider.main`                                         |
| `sylius.state_provider.read`                                         | `sylius_resource.state_provider.read`                                         |
| `sylius.state_provider.security`                                     | `sylius_resource.state_provider.security`                                     |
| `sylius.state_provider.validate`                                     | `sylius_resource.state_provider.validate`                                     |
| `sylius.state_responder`                                             | `sylius_resource.state_responder`                                             |
| `sylius.state_responder.api`                                         | `sylius_resource.state_responder.api`                                         |
| `sylius.state_responder.html`                                        | `sylius_resource.state_responder.html`                                        |
| `sylius.storage.cookie`                                              | `sylius_resource.storage.cookie`                                              |
| `sylius.storage.session`                                             | `sylius_resource.storage.session`                                             |
| `sylius.symfony.routing.loader.resource`                             | `sylius_resource.symfony.routing.loader.resource`                             |
| `sylius.translatable_entity_locale_assigner`                         | `sylius_resource.translatable_entity_locale_assigner`                         |
| `sylius.translation.translatable_listener.doctrine.orm`              | `sylius_resource.translation.translatable_listener.doctrine.orm`              |
| `sylius.translation_locale_provider`                                 | `sylius_resource.translation_locale_provider`                                 |
| `sylius.translation_locale_provider.immutable`                       | `sylius_resource.translation_locale_provider.immutable`                       |
| `sylius.twig.context.factory`                                        | `sylius_resource.twig.context.factory`                                        |
| `sylius.twig.context.factory.default`                                | `sylius_resource.twig.context.factory.default`                                |
| `sylius.twig.context.factory.legacy`                                 | `sylius_resource.twig.context.factory.legacy`                                 |
| `sylius.twig.context.factory.request`                                | `sylius_resource.twig.context.factory.request`                                |

#### Routing Path

Routing paths may have been changed depending on your configuration.

*Using ResourceController*

```yaml
# config/packages/
sylius_resource:
    routing_path_bc_layer: false
```

If you have disabled the routing path bc-layer, the bulk delete operations will have this path change:

example:
```diff
-/science-books/bulk_delete
+/science-books/bulk-delete
```

*Using the new routing system with `AsResource` attribute and operations*

If the shortName of your operation contains an underscore, it will be replaced by a dash.

example:
```diff
-/subscriptions/bulk_delete
+/subscriptions/bulk-delete
-/subscriptions/bulk_publish
+/subscriptions/bulk-publish
```

Note this will keep an underscore if you have configured the resource bundle like this:
```yaml
# config/packages/
sylius_resource:
    path_segment_name_generator: sylius.metadata.path_segment_name_generator.underscore
```

Please note this configuration is not recommended for SEO.

#### Default resource form

The default form (`Sylius\Bundle\ResourceBundle\Form\Type\DefaultResourceType`, used when a resource has no form type)
now renders Doctrine enum fields (`enumType` mapping) with an `EnumType`. Before, they could not be rendered nor submitted.

A better default form, built with the new field guessers, can be enabled. It is opt-in, as it changes the rendered fields,
and could become the default in 2.0:

```yaml
# config/packages/sylius_resource.yaml
sylius_resource:
    default_form:
        field_guessing: true
```

With this option:

* date, datetime and time fields use the `single_text` widget (with the right `input` option for immutable types);
* enums use an `EnumType`;
* relations are labelled with `__toString()`, else the first readable `name`, `title`, `label` or `code` property,
  else their identifier (whatever its name: `id`, `uuid`...);
* inverse-side relations (one-to-many, `mappedBy` side) are not added anymore, as their changes are not persisted;
* json, simple_array and binary fields are not added anymore, as they cannot be edited with a single input;
* labels use the `<app>.form.<resource>.<field>` or `<app>.ui.<field>` translation key when it exists
  (e.g. `app.form.book.published_at` or `app.ui.published_at`), else the humanized field name as before.

`Sylius\Bundle\ResourceBundle\Form\Builder\DefaultFormBuilderInterface` has been moved to
`Sylius\Resource\Symfony\Form\Builder\DefaultFormBuilderInterface`. The old name is kept as an alias.

## UPGRADE FOR `1.14.x`

### FROM `1.14.1` to `1.14.2`

#### Validator Constraints

The `Enabled`, `Disabled` and `UniqueWithinCollectionConstraint` constraints now use named arguments
(`#[HasNamedArguments]`) to be compatible with Symfony 8.

Passing an array of options to configure these constraints is deprecated and will be removed in 2.0.
Use named arguments instead:

```php
// Before (deprecated)
new Enabled(['message' => 'My message']);

// After
new Enabled(message: 'My message');
```

### FROM `1.13.x` to `1.14.x`

#### Minimal Requirements

The minimum required PHP version is now 8.2.

#### Routing Path

Routing paths may have been changed depending on your configuration.

| behat/transliterator | Routing Path BC-layer | Routing paths |
|----------------------|-----------------------|---------------|
| ✅ Installed          | ✅ Enabled by default  | ✅ Unchanged   |
| ❌ Not installed      | ❌ Disabled by default | ❌ Changed     |

If you want to keep the previous paths, please follow these following steps:

1. Make sure to have Behat transliterator installed.

```shell
composer require behat/transliterator
```

2/ Ensure routing path bc-layer is enabled

```yaml
# config/packages/
sylius_resource:
    routing_path_bc_layer: true
```

When using the `ResourceController` for your routes and when the BC-layer is enabled, the routing path
contains a trailing slash by default. In 2.x, it will be removed.
You can disable the BC-layer to remove these trailing slashes on all your routes and be prepared for the 2.x release.

If you are using the new Routing system with `AsResource` attribute and operations, this change has no effect, there is
no trailing slash in both configuration.

```yaml
# config/packages/
sylius_resource:
    routing_path_bc_layer: false
```

| Routing system               | Routing Path BC-layer | Trailing slash |
|------------------------------|-----------------------|----------------|
| Using the ResourceController | ✅ Enabled             | ✅              |
| Using the ResourceController | ❌ Disabled            | ❌              |
| Using AsResource attribute   | ✅ Enabled             | ❌              |
| Using AsResource attribute   | ❌ Disabled            | ❌              |

The routing path uses dashes to separate words by default. Eg: `/shipping-categories`.
On the new routing system only, you can configure using underscores instead. Eg: `/shipping_categories`

```yaml
# config/packages/
sylius_resource:
    path_segment_name_generator: sylius.metadata.path_segment_name_generator.underscore
```

Note that even if this is configurable, it's recommended to use dashes to separate the words for SEO.

*Source:*
* https://developers.google.com/search/docs/crawling-indexing/url-structure

## UPGRADE FOR `1.13.x`

### FROM `1.12.x` to `1.13.x`

The `Sylius\Resource\Exception\VariantWithNoOptionsValuesException` and
`Sylius\Component\Resource\Exception\VariantWithNoOptionsValuesException`
classes have been deprecated and will be removed in `2.0`.

## UPGRADE FOR `1.12.x`

### FROM `1.11.x` to `1.12.x`

In preparation of removal, following dependencies were moved to optional requirements. If still in use by your app,
require them explicitly in your `composer.json`.

* friendsofsymfony/rest-bundle
* jms/serializer-bundle
* willdurand/hateoas-bundle
* winzou/state-machine-bundle

## UPGRADE FOR `1.11.x`

### FROM `1.11.0` to `1.11.1`

The `Sylius\Bundle\ResourceBundle\EventListener\ORMTranslatableListener` service has become a Doctrine subscriber again
to fully support Symfony 5.

### FROM `1.10.x` to `1.11.x`

We remove the default mapping paths which are used to read PHP 8 attributes to build routes.

To configure this default value, please edit your `config/packages/sylius_resource.yaml` file to add your mapping paths
manually:

```yaml
# config/packages/sylius_resource.yaml
sylius_resource:
    mapping:
        paths:
            - '%kernel.project_dir%/src/Entity'
```

These following services are now Doctrine listeners instead of Doctrine subscribers (
@see https://github.com/symfony/symfony/issues/49586)

* Sylius\Bundle\ResourceBundle\EventListener\ORMTranslatableListener
* Sylius\Bundle\ResourceBundle\EventListener\ORMRepositoryClassSubscriber
* Sylius\Bundle\ResourceBundle\EventListener\ORMMappedSuperClassSubscriber

Applied the `UniqueEntity` constraint for `locale` and `translatable` fields, and added `NotBlank` & `Locale`
constraints for the `locale` property in classes extending `Sylius\Resource\Model\AbstractTranslation`.

Applied the `Valid` constraint for the `getTranslations` method for objects implementing
`Sylius\Resource\Model\TranslatableInterface`.

## UPGRADE FOR `1.10.x`

### FROM `1.9.x` to `1.10.x`

- failed form response status code returned from the `ResourceController::createAction` and
  `ResourceController::updateAction` changed from `200` to `422`

  see: https://github.com/Sylius/SyliusResourceBundle/pull/488. This is technically a bug fix, but could break the
  application
  if your logic is based on this bugged previous status code

## UPGRADE FOR `1.7.x`

### FROM `1.6.x` TO `1.7.x`

#### Dependencies

- `jms/serializer` and `jms/serializer-bundle` from `2.x` to `3.x`:

  follow their upgrade process
  for [the component](https://github.com/schmittjoh/serializer/blob/master/UPGRADING.md#from-2x-to-300)
  and [the bundle](https://github.com/schmittjoh/JMSSerializerBundle/blob/master/UPGRADING.md#upgrading-from-2x-to-30);
  if you're getting errors about serializing the entity manager, consider changing the serialized type
  from `array` to `iterable` for Doctrine collections in your models

- `friendsofsymfony/rest-bundle` from `2.x` to `3.x`:

  follow their [upgrade process](https://github.com/FriendsOfSymfony/FOSRestBundle/blob/3.x/UPGRADING-3.0.md);
  if you're using this bundle to render HTML templates as well, replace it with direct calls to Twig
  and handle only the REST logic via this
  bundle ([see this PR for more](https://github.com/Sylius/SyliusResourceBundle/pull/167/files))

- `willdurand/hateoas` from `2.x` to `3.x`:

  follow their [upgrade process](https://github.com/willdurand/Hateoas/blob/master/UPGRADING.md#from-2120-to-300)

- from `white-october/pagerfanta-bundle` `^1.0` to `babdev/pagerfanta-bundle` `^2.5`:

  follow
  their [upgrade process](https://github.com/BabDev/PagerfantaBundle/blob/2.x/UPGRADE-2.0.md#migrate-from-whiteoctoberpagerfantabundle-1x-to-babdevpagerfantabundle-20)

- `doctrine/persistence` from `1.x` to `2.x` (if applicable):

  replace `Doctrine\Common\Persistence` with `Doctrine\Persistence` in your codebase

#### Example

You can find an exemplary upgrade to this version of ResourceBundle on Sylius repository
in [this PR](https://github.com/Sylius/Sylius/pull/12084).

## UPGRADE FOR `1.3.x`

### FROM `1.3.x` TO `1.3.13`

If you're using an "Accept" HTTP header to set the serialization groups, you need to define allowed groups
either by passing them as default in `serialization_groups` setting or marking them as allowed in
`allowed_serialization_groups` setting, both settings are set in the route definition (under `_sylius` key).
