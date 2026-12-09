## UPGRADE FOR `1.15.x`

### FROM `1.14.x` to `1.15.x`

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
