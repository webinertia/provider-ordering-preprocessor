<?php

declare(strict_types=1);

/**
 * This file is part of the Webware ConfigManager Provider Ordering package.
 *
 * Copyright (c) 2026 Joey Smith <jsmith@webinertia.net>
 * and contributors.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace WebwareTestIntegration\ConfigManagerProviderOrdering;

use Laminas\ConfigAggregator\ConfigAggregator as LaminasConfigAggregator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\ConfigManager\Exception;
use Webware\ConfigManager\Provider\Declaration;
use Webware\ConfigManager\Provider\DeclarationReader;
use Webware\ConfigManager\Provider\OrderGraph;
use Webware\ConfigManager\Provider\PositionIndex;
use Webware\ConfigManager\Provider\ProviderOrderResolver;
use WebwareTest\ConfigManagerProviderOrdering\TestAssets\BaseKeyProvider;
use WebwareTest\ConfigManagerProviderOrdering\TestAssets\CycleAProvider;
use WebwareTest\ConfigManagerProviderOrdering\TestAssets\CycleBProvider;
use WebwareTest\ConfigManagerProviderOrdering\TestAssets\WinningProvider;

/**
 * Asserts the whole point of this package: the ordering is available to a stock
 * `laminas/laminas-config-aggregator` with no change to that class.
 *
 * `ConfigAggregator::__construct()` runs `preProcessProviders()` before
 * `validateNoDuplicateProviders()` and before anything merges, so a pre-processor can
 * decide the order that merging then honours. Both accepted forms are exercised, because
 * the aggregator instantiates a class-string with no arguments and refuses one that
 * cannot be.
 */
#[CoversClass(ProviderOrderResolver::class)]
#[CoversClass(DeclarationReader::class)]
#[CoversClass(Declaration::class)]
#[CoversClass(OrderGraph::class)]
#[CoversClass(PositionIndex::class)]
final class PreProcessorContractTest extends TestCase
{
    #[Test]
    public function aCycleSurfacesFromTheAggregatorRatherThanResolvingSilently(): void
    {
        $this->expectException(Exception\InvalidArgumentException::class);

        new LaminasConfigAggregator(
            providers    : [CycleAProvider::class, CycleBProvider::class],
            preProcessors: [new ProviderOrderResolver()],
        );
    }

    #[Test]
    public function anInstanceSuppliedAsAPreProcessorOrdersTheProviders(): void
    {
        $aggregator = new LaminasConfigAggregator(
            providers    : [WinningProvider::class, BaseKeyProvider::class],
            preProcessors: [new ProviderOrderResolver()],
        );

        static::assertSame(['shared' => 'winner'], $aggregator->getMergedConfig());
    }

    #[Test]
    public function theClassStringFormIsAcceptedAndAgreesWithTheInstanceForm(): void
    {
        // The aggregator resolves a class-string by instantiating it with no arguments,
        // which only works while the resolver keeps a no-argument constructor.
        $byClass = new LaminasConfigAggregator(
            providers    : [WinningProvider::class, BaseKeyProvider::class],
            preProcessors: [ProviderOrderResolver::class],
        );

        static::assertSame(['shared' => 'winner'], $byClass->getMergedConfig());
    }

    #[Test]
    public function theResultDoesNotDependOnTheOrderTheInstallerProduced(): void
    {
        $forward = new LaminasConfigAggregator(
            providers    : [WinningProvider::class, BaseKeyProvider::class],
            preProcessors: [new ProviderOrderResolver()],
        );
        $reverse = new LaminasConfigAggregator(
            providers    : [BaseKeyProvider::class, WinningProvider::class],
            preProcessors: [new ProviderOrderResolver()],
        );

        static::assertSame($forward->getMergedConfig(), $reverse->getMergedConfig());
    }

    #[Test]
    public function theUnmodifiedAggregatorLosesTheSharedKeyWithoutThePreProcessor(): void
    {
        // The failure this package exists to prevent, reproduced on the stock class.
        $aggregator = new LaminasConfigAggregator(
            providers: [WinningProvider::class, BaseKeyProvider::class],
        );

        static::assertSame(['shared' => 'base'], $aggregator->getMergedConfig());
    }
}
