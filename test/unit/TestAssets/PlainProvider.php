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

/** A provider that declares no ordering, so it keeps whatever position it is given. */
final class PlainProvider
{
    public function __invoke(): array
    {
        return [];
    }
}
