# webware/webware-configmanager-provider-ordering

[![PHP Version](https://img.shields.io/packagist/php-v/webware/webware-configmanager-provider-ordering)](https://packagist.org/packages/webware/webware-configmanager-provider-ordering)
[![Latest Version](https://img.shields.io/packagist/v/webware/webware-configmanager-provider-ordering)](https://packagist.org/packages/webware/webware-configmanager-provider-ordering)
[![License](https://img.shields.io/github/license/webinertia/webware-configmanager-provider-ordering)](LICENSE)
[![Continuous Integration](https://github.com/webinertia/webware-configmanager-provider-ordering/actions/workflows/required/webinertia/.github/.github/workflows/continuous-integration.yml/badge.svg)](https://github.com/webinertia/webware-configmanager-provider-ordering/actions/workflows/required/webinertia/.github/.github/workflows/continuous-integration.yml)
[![codecov](https://codecov.io/gh/webinertia/webware-configmanager-provider-ordering/graph/badge.svg)](https://codecov.io/gh/webinertia/webware-configmanager-provider-ordering)
[![Mutation testing badge](https://img.shields.io/endpoint?style=flat&url=https%3A%2F%2Fbadge-api.stryker-mutator.io%2Fgithub.com%2Fwebinertia%2Fwebware-configmanager-provider-ordering%2F2.0.x)](https://dashboard.stryker-mutator.io/reports/github.com/webinertia/webware-configmanager-provider-ordering/2.0.x)

Lets a config provider declare its own position in the list. The classes ship under the `Webware\ConfigManager`
namespace, so one implementation serves both consumers: `webware/webware-configmanager`, which requires this package,
and a plain `laminas/laminas-config-aggregator` application, which uses the resolver as a pre-processor. Nothing in
laminas is modified or replaced.

For an application already using the aggregator, the whole change is one argument:

```php
use Laminas\ConfigAggregator\ConfigAggregator;
use Webware\ConfigManager\Provider\ProviderOrderResolver;

$aggregator = new ConfigAggregator(
    providers     : $providers,
    preProcessors : [new ProviderOrderResolver()],
);
```

## The problem it solves

`ConfigAggregator` merges providers in the order it is given them, and the last one to
contribute a key wins it. `laminas-component-installer` prepends whatever it writes to
`config/config.php`, so a package installed last lands first and loses every key it shares
with a package it builds on. The usual remedy is reordering that file by hand after each
install, which is either forgotten or silently undone by the next install.

## Declaring a position

The package that needs to override something says so on itself:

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

`LoadBefore` is the mirror, for a package that must get out of the way. Both may be
present, and `LoadBefore` may be repeated.

## What it guarantees

| Situation | Behaviour |
|---|---|
| No provider declares anything | The list comes back exactly as given, so adding the resolver changes nothing |
| Some providers declare, others do not | The declarations are honoured and every undeclared provider keeps its relative position |
| A declaration names a class the application does not install | Ignored, because a package cannot know which of its peers the host installed |
| Declarations loop | `Exception\InvalidArgumentException` naming the participants, rather than silently picking a winner |

The sort is a stable topological sort: each pass emits the earliest remaining entry whose
requirements have all been emitted. That is what makes the first guarantee true rather than
a special case.

## Why a pre-processor

`ConfigAggregator::__construct()` runs `preProcessProviders()` before
`validateNoDuplicateProviders()` and before any provider is invoked, so a pre-processor
decides the order that merging then honours. It is the only extension point that runs early
enough, and using it means this package adds no constructor argument, no required wiring and
no change of behaviour for anyone who does not opt in.

## The shared namespace

The classes here are the ones `webware-configmanager` shipped under the same names up to 1.0:

| Namespace | Contents |
|---|---|
| `Webware\ConfigManager\Attribute` | `LoadAfter`, `LoadBefore` |
| `Webware\ConfigManager\Provider` | `ProviderOrderResolver`, `DeclarationReader`, `Declaration`, `OrderGraph`, `PositionIndex`, `ProviderReference`, `Relation` |
| `Webware\ConfigManager\Exception` | `ExceptionInterface`, `InvalidArgumentException` |

Composer resolves a PSR-4 prefix from the dependent package first, and from the dependency when the dependent has no
file for that class. `webware-configmanager` 2.0 therefore deletes its copies and requires this package, and both
package sets resolve without a name collision. An application changes nothing: it keeps using
`Webware\ConfigManager\Provider\ProviderOrderResolver`.

The two `Attribute` classes and the two `Exception` classes are metadata and value types, and they are declared in both
packages on purpose. Reflection matches an attribute by its declared class name, so one name cannot stand in for the
other, and an application that already declares the attribute keeps working either way.

## Requirements

- PHP 8.4, 8.5 or 8.6.
- `laminas/laminas-config-aggregator` in the application. It is a dev dependency here,
  because no class in `src/` references Laminas: the resolver implements the calling
  convention and nothing else, so it works with any aggregator that honours it.

There is no `ConfigProvider` and no runtime dependency. The package contributes no
configuration, so it registers nothing into the list it exists to order.

## Attribution

The ordering was developed in `webware/webware-configmanager` and lived there until 2.0, when it moved here so both
consumers could share one implementation. Both packages are BSD-3-Clause; the copyright notice and licence text are in
[LICENSE](LICENSE).
