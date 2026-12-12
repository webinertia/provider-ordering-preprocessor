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

/**
 * A single entry from a provider list, as the ordering reads it.
 *
 * A declaration names a class, so this is the one place that decides what an entry is
 * called: both a class-string and an instance name their class, and anything else names
 * none, which is also what an ordering declaration can never match.
 *
 * @internal
 */
final class ProviderReference
{
    /**
     * @param string $label How the entry is named in an error message.
     * @param null|string $class The class the entry denotes, or null when it denotes none.
     */
    private function __construct(
        public readonly string $label,
        public readonly ?string $class,
    ) {}

    public static function of(mixed $value): self
    {
        return new self(self::labelOf($value), self::classOf($value));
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
