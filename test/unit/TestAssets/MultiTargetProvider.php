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

namespace WebwareTest\ConfigManagerProviderOrdering\TestAssets;

use Webware\ConfigManager\Attribute\LoadAfter;
use Webware\ConfigManager\Attribute\LoadBefore;

/** Uses a variadic argument and two attributes at once. */
#[LoadAfter(EarlyProvider::class, PlainProvider::class)]
#[LoadBefore(LateProvider::class)]
final class MultiTargetProvider
{
    public function __invoke(): array
    {
        return [];
    }
}
