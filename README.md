# webware/webware-configmanager-provider-ordering

[![PHP Version](https://img.shields.io/packagist/php-v/webware/webware-configmanager-provider-ordering)](https://packagist.org/packages/webware/webware-configmanager-provider-ordering)
[![Latest Version](https://img.shields.io/packagist/v/webware/webware-configmanager-provider-ordering)](https://packagist.org/packages/webware/webware-configmanager-provider-ordering)
[![License](https://img.shields.io/github/license/webinertia/webware-configmanager-provider-ordering)](LICENSE)
[![Continuous Integration](https://github.com/webinertia/webware-configmanager-provider-ordering/actions/workflows/required/webinertia/.github/.github/workflows/continuous-integration.yml/badge.svg)](https://github.com/webinertia/webware-configmanager-provider-ordering/actions/workflows/required/webinertia/.github/.github/workflows/continuous-integration.yml)
[![codecov](https://codecov.io/gh/webinertia/webware-configmanager-provider-ordering/graph/badge.svg)](https://codecov.io/gh/webinertia/webware-configmanager-provider-ordering)
[![Mutation testing badge](https://img.shields.io/endpoint?style=flat&url=https%3A%2F%2Fbadge-api.stryker-mutator.io%2Fgithub.com%2Fwebinertia%2Fwebware-configmanager-provider-ordering%2F1.0.x)](https://dashboard.stryker-mutator.io/reports/github.com/webinertia/webware-configmanager-provider-ordering/1.0.x)

Provider lists ordered by declarations the providers carry. Ships under `Webware\ConfigManager`, for
`webware/webware-configmanager` and `laminas/laminas-config-aggregator`.

## What it does

- `Provider\ProviderOrderResolver` orders a provider list from the declarations it finds.
- `Attribute\LoadAfter` and `Attribute\LoadBefore` carry those declarations. Both repeatable.
- No declarations: the list is returned unchanged. Undeclared providers keep their position.
- A declaration naming a class the application does not install is ignored.
- A declaration cycle throws `Exception\InvalidArgumentException` naming the participants.

## Use

```php
use Laminas\ConfigAggregator\ConfigAggregator;
use Webware\ConfigManager\Provider\ProviderOrderResolver;

$aggregator = new ConfigAggregator($providers, preProcessors: [new ProviderOrderResolver()]);
```

```php
use Webware\ConfigManager\Attribute\LoadAfter;

#[LoadAfter(LaminasViewConfigProvider::class)]
final class ConfigProvider
{
    public function __invoke(): array
    {
        return ['view_helpers' => [/* ... */]];
    }
}
```

`webware-configmanager` applies the resolver. An application using it changes nothing.

## How

- `__invoke(iterable $providers): list` matches `ConfigAggregator::$preProcessors`, which runs before any provider is
  invoked, so the order decided here is the order the merge honours.
- Attributes are read by reflection, so providers implement nothing and are read by class.
- Stable topological sort: each pass emits the earliest entry whose requirements are emitted, so an unconstrained list
  is unchanged.
- No Laminas reference in `src/`; `laminas/laminas-config-aggregator` is a dev dependency for the integration test.
- Composer resolves a shared PSR-4 prefix from the dependent package first and falls through to the dependency, so
  `webware-configmanager` can drop its copies once it requires this package. The attribute and exception classes stay
  declared in both, because reflection matches an attribute by its declared class name.

## Requirements

PHP 8.4, 8.5 or 8.6. No runtime dependency; the package contributes no configuration.
