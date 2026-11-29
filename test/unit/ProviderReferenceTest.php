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

namespace WebwareTest\ProviderOrdering;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;
use Webware\ProviderOrdering\DeclarationReader;
use Webware\ProviderOrdering\ProviderReference;
use WebwareTest\ProviderOrdering\TestAssets\PlainProvider;

use function get_debug_type;
use function spl_object_id;

#[CoversClass(ProviderReference::class)]
final class ProviderReferenceTest extends TestCase
{
    #[Test]
    public function aClassStringIsLabelledWithItAndDenotesItsClass(): void
    {
        $reference = ProviderReference::of(PlainProvider::class);

        static::assertSame(PlainProvider::class, $reference->label);
        static::assertSame(PlainProvider::class, $reference->class);
    }

    #[Test]
    public function aClosureIsLabelledAsAClosure(): void
    {
        // A closure is an object, so it names its runtime class. It still carries no
        // declarations, which DeclarationReader proves separately, because there is
        // nothing on the Closure class itself to read.
        $reference = ProviderReference::of(static fn(): array => []);

        static::assertSame('Closure', $reference->label);
        static::assertSame('Closure', $reference->class);
        static::assertSame([], DeclarationReader::read(static fn(): array => []));
    }

    #[Test]
    public function anInstanceIsLabelledWithItsClass(): void
    {
        // The label must be usable in an error message, so it is the class name rather
        // than something derived from the object.
        $provider  = new PlainProvider();
        $reference = ProviderReference::of($provider);

        static::assertSame($provider::class, $reference->label);
        static::assertSame($provider::class, $reference->class);
    }

    #[Test]
    public function anObjectThatIsNotAProviderIsStillLabelledWithItsClass(): void
    {
        $reference = ProviderReference::of(new stdClass());

        static::assertSame(stdClass::class, $reference->label);
        static::assertSame(stdClass::class, $reference->class);
    }

    #[Test]
    public function aValueThatIsNotAStringOrObjectDenotesNoClass(): void
    {
        foreach ([[], 7, null] as $value) {
            $reference = ProviderReference::of($value);

            static::assertSame(get_debug_type($value), $reference->label);
            static::assertNull($reference->class);
        }
    }

    #[Test]
    public function twoInstancesOfOneClassShareAClassButNotTheirLabel(): void
    {
        $first  = ProviderReference::of(new PlainProvider());
        $second = ProviderReference::of(new PlainProvider());

        static::assertSame($first->class, $second->class);
        static::assertNotSame(spl_object_id($first), spl_object_id($second));
    }
}
