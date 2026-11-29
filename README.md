# webware/webware-provider-ordering-preprocessor

[![PHP Version](https://img.shields.io/packagist/php-v/webware/webware-provider-ordering-preprocessor)](https://packagist.org/packages/webware/webware-provider-ordering-preprocessor)
[![Latest Version](https://img.shields.io/packagist/v/webware/webware-provider-ordering-preprocessor)](https://packagist.org/packages/webware/webware-provider-ordering-preprocessor)
[![License](https://img.shields.io/github/license/webinertia/webware-provider-ordering-preprocessor)](LICENSE)
[![Continuous Integration](https://github.com/webinertia/webware-provider-ordering-preprocessor/actions/workflows/required/webinertia/.github/.github/workflows/continuous-integration.yml/badge.svg)](https://github.com/webinertia/webware-provider-ordering-preprocessor/actions/workflows/required/webinertia/.github/.github/workflows/continuous-integration.yml)
[![codecov](https://codecov.io/gh/webinertia/webware-provider-ordering-preprocessor/graph/badge.svg)](https://codecov.io/gh/webinertia/webware-provider-ordering-preprocessor)
[![Mutation testing badge](https://img.shields.io/endpoint?style=flat&url=https%3A%2F%2Fbadge-api.stryker-mutator.io%2Fgithub.com%2Fwebinertia%2Fwebware-provider-ordering-preprocessor%2F1.0.x)](https://dashboard.stryker-mutator.io/reports/github.com/webinertia/webware-provider-ordering-preprocessor/1.0.x)

Lets a config provider declare its own position in the list, as a pre-processor for
`laminas/laminas-config-aggregator`. Nothing in that package is modified or replaced.

For an application already using the aggregator, the whole change is one argument:

```php
use Laminas\ConfigAggregator\ConfigAggregator;
use Webware\ProviderOrdering\ProviderOrderResolver;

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
use Webware\ProviderOrdering\Attribute\LoadAfter;

#[LoadAfter(LaminasViewConfigProvider::class)]
final class ConfigProvider
{
    public function __invoke(): array
    {
        return ['view_helpers' => [ /* ... */ ]];
    }
}
```

`LoadBefore` is the mirror, for a package that must get out of the way. Both may be
present, and `LoadBefore` may be repeated.

## What it guarantees

| Situation | Behaviour |
|---|---|
| No provider declares anything | The list comes back exactly as given, so adding the pre-processor changes nothing |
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

## Requirements

- PHP 8.4, 8.5 or 8.6.
- `laminas/laminas-config-aggregator` in the application. It is a dev dependency here,
  because no class in `src/` references Laminas: the resolver implements the calling
  convention and nothing else, so it works with any aggregator that honours it.

There is no `ConfigProvider` and no runtime dependency. The package contributes no
configuration, so it registers nothing into the list it exists to order.

## Attribution

Extracted from `webware/webware-configmanager`, where the ordering was developed and is
still in use. Both are BSD-3-Clause; the copyright notice and licence text are in
[LICENSE.md](LICENSE.md).
