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

namespace WebwareTest\ConfigManagerProviderOrdering;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\ConfigManager\Provider\Declaration;
use Webware\ConfigManager\Provider\DeclarationReader;
use Webware\ConfigManager\Provider\OrderGraph;
use Webware\ConfigManager\Provider\PositionIndex;
use Webware\ConfigManager\Provider\ProviderOrderResolver;
use WebwareTest\ConfigManagerProviderOrdering\TestAssets\BaseKeyProvider;
use WebwareTest\ConfigManagerProviderOrdering\TestAssets\EarlyProvider;
use WebwareTest\ConfigManagerProviderOrdering\TestAssets\LateProvider;
use WebwareTest\ConfigManagerProviderOrdering\TestAssets\MultiTargetProvider;
use WebwareTest\ConfigManagerProviderOrdering\TestAssets\OtherPlainProvider;
use WebwareTest\ConfigManagerProviderOrdering\TestAssets\PlainProvider;
use WebwareTest\ConfigManagerProviderOrdering\TestAssets\WinningProvider;

use function array_values;

/**
 * Every input order of a fully constrained provider set has to resolve to one output order.
 *
 * The risk this covers is the one the feature exists for: `laminas-component-installer`
 * prepends what it writes, so the list a host application ends up with bears no relation
 * to the order its packages intend. A declaration set that fully orders its members must
 * therefore produce the same result for every permutation of that input, and
 * {@see ProviderOrderResolverTest} only ever exercises one or two of them.
 *
 * The sets below are fully constrained on purpose. A provider that declares nothing keeps
 * whatever position it is given, so it belongs in a stability test rather than here.
 */
#[CoversClass(ProviderOrderResolver::class)]
#[CoversClass(DeclarationReader::class)]
#[CoversClass(Declaration::class)]
#[CoversClass(OrderGraph::class)]
#[CoversClass(PositionIndex::class)]
final class ProviderOrderPermutationTest extends TestCase
{
    /** @return iterable<string, array{list<class-string>, list<class-string>}> */
    public static function permutationsOfConstrainedSets(): iterable
    {
        $sets = [
            // LoadBefore one way, LoadAfter the other, the target in the middle.
            'before and after one target' => [
                [EarlyProvider::class, PlainProvider::class, LateProvider::class],
                [EarlyProvider::class, PlainProvider::class, LateProvider::class],
            ],
            // Two attributes on one class, one of them variadic.
            'variadic arguments with two attributes' => [
                [MultiTargetProvider::class, EarlyProvider::class, PlainProvider::class,       LateProvider::class],
                [EarlyProvider::class,       PlainProvider::class, MultiTargetProvider::class, LateProvider::class],
            ],
            // The installer scenario: the overriding package is listed first.
            'an override listed before its base' => [
                [WinningProvider::class, BaseKeyProvider::class],
                [BaseKeyProvider::class, WinningProvider::class],
            ],
        ];

        foreach ($sets as $name => [$list, $expected]) {
            foreach (self::permutations($list) as $index => $permutation) {
                yield "{$name}, input {$index}" => [$permutation, $expected];
            }
        }
    }

    /**
     * @param list<class-string> $items
     * @return iterable<int, list<class-string>>
     */
    private static function permutations(array $items): iterable
    {
        if ([] === $items) {
            yield [];

            return;
        }

        foreach ($items as $index => $item) {
            $rest = $items;
            unset($rest[$index]);

            foreach (self::permutations(array_values($rest)) as $permutation) {
                yield [$item, ...$permutation];
            }
        }
    }

    /**
     * @param list<class-string> $input
     * @param list<class-string> $expected
     */
    #[Test]
    #[DataProvider('permutationsOfConstrainedSets')]
    public function aFullyConstrainedSetResolvesToTheSameOrderWhateverTheInputOrder(
        array $input,
        array $expected,
    ): void {
        static::assertSame($expected, new ProviderOrderResolver()->order($input));
    }

    #[Test]
    public function anUnconstrainedProviderKeepsItsPositionWhileAConstraintResolves(): void
    {
        // Stability is the whole reason this can be applied to an existing list: an entry
        // with no declaration is never moved ahead of one that precedes it, and the
        // constrained pair still resolves around it.
        static::assertSame(
            [OtherPlainProvider::class, EarlyProvider::class, PlainProvider::class],
            new ProviderOrderResolver()->order([
                OtherPlainProvider::class,
                PlainProvider::class,
                EarlyProvider::class,
            ]),
        );
    }
}
