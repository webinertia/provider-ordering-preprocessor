<?php

declare(strict_types=1);

/**
 * This file is part of the Webware Provider Ordering Preprocessor package.
 *
 * Copyright (c) 2026 Joey Smith <jsmith@webinertia.net>
 * and contributors.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace WebwareTest\ProviderOrdering\Attribute;

use Not\A\Real\Provider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionException;
use Webware\ProviderOrdering\Attribute\LoadAfter;
use Webware\ProviderOrdering\Attribute\LoadBefore;
use WebwareTest\ProviderOrdering\TestAssets\DanglingProvider;
use WebwareTest\ProviderOrdering\TestAssets\EarlyProvider;
use WebwareTest\ProviderOrdering\TestAssets\LateProvider;
use WebwareTest\ProviderOrdering\TestAssets\MultiTargetProvider;
use WebwareTest\ProviderOrdering\TestAssets\PlainProvider;

use function array_map;

#[CoversClass(LoadAfter::class)]
#[CoversClass(LoadBefore::class)]
final class OrderingAttributeTest extends TestCase
{
    /**
     * @param class-string $class
     * @param class-string $attribute
     * @return list<LoadAfter|LoadBefore>
     * @throws ReflectionException
     */
    private static function instances(string $class, string $attribute): array
    {
        return array_map(
            static fn(ReflectionAttribute $reflection) => $reflection->newInstance(),
            new ReflectionClass($class)->getAttributes($attribute),
        );
    }

    #[Test]
    public function afterAndBeforeAreReadIndependently(): void
    {
        static::assertCount(1, self::instances(MultiTargetProvider::class, LoadBefore::class));
        static::assertSame(
            [LateProvider::class],
            self::instances(MultiTargetProvider::class, LoadBefore::class)[0]->providers,
        );
    }

    #[Test]
    public function aTargetThatDoesNotExistIsStillDeclared(): void
    {
        // Nothing can be resolved at read time, because a package cannot know which of its
        // peers the application installed.
        static::assertSame(
            [Provider::class],
            self::instances(DanglingProvider::class, LoadAfter::class)[0]->providers,
        );
    }

    #[Test]
    public function aVariadicArgumentBecomesAListOfTargets(): void
    {
        $attributes = self::instances(MultiTargetProvider::class, LoadAfter::class);

        static::assertCount(1, $attributes);
        static::assertSame(
            [
                EarlyProvider::class,
                PlainProvider::class,
            ],
            $attributes[0]->providers,
        );
    }
}
