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

namespace Webware\ConfigManager\Provider;

use function get_debug_type;
use function is_object;
use function is_string;
use function spl_object_id;

/**
 * A single entry from a provider list, with the parts used to report on it.
 *
 * A declaration names a class, so this is the one place that decides what an entry is
 * called: both a class-string and an instance name their class, and anything else names
 * none, which is also what an ordering declaration can never match.
 *
 * The identity and the label are classified alongside so that an error message and a
 * duplicate check can never disagree about what the caller actually supplied.
 *
 * @internal
 */
final class ProviderReference
{
    /**
     * @param mixed $value The entry exactly as it was supplied.
     * @param string $label How the entry is named in an error message.
     * @param null|string $class The class the entry denotes, or null when it denotes none.
     * @param null|string $identity What distinguishes duplicates, or null when the entry
     *     is not subject to the duplicate check at all.
     */
    private function __construct(
        public readonly mixed $value,
        public readonly string $label,
        public readonly ?string $class,
        public readonly ?string $identity,
    ) {}

    public static function of(mixed $value): self
    {
        return new self($value, self::labelOf($value), self::classOf($value), self::identityOf($value));
    }

    /**
     * The class a reference denotes.
     *
     * Both a class-string and an instance name their class; anything else names none,
     * which is also what an ordering declaration can never match.
     */
    private static function classOf(mixed $value): ?string
    {
        return match (true) {
            is_string($value) => $value,
            is_object($value) => $value::class,
            default           => null,
        };
    }

    /**
     * Distinguish two references to the same provider.
     *
     * A class-string is its own identity. An instance is identified by object handle,
     * so two instances of one class are not mistaken for a duplicate.
     *
     * Anything else has no identity, and the duplicate check has to skip it rather than
     * invent one: a callable that is not an object, an array callable above all, is
     * skipped by `Laminas\ConfigAggregator\ConfigAggregator::validateNoDuplicateProviders()`
     * too. Giving every array the same identity instead rejects two distinct providers as
     * duplicates, which is a divergence from the class this package replaces.
     *
     * @return null|string Null when the reference is not subject to the duplicate check.
     */
    private static function identityOf(mixed $value): ?string
    {
        if (is_string($value)) {
            return "class:{$value}";
        }

        if (! is_object($value)) {
            return null;
        }

        return 'object:' . $value::class . ':' . spl_object_id($value);
    }

    /**
     * Name a reference for an error message.
     *
     * A class-string is named as itself; everything else is named by its type, which
     * for an object is already its class name and for a Closure is already "Closure".
     */
    private static function labelOf(mixed $value): string
    {
        return is_string($value) ? $value : get_debug_type($value);
    }
}
