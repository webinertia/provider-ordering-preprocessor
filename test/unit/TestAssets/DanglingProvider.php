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

namespace WebwareTest\ProviderOrdering\TestAssets;

use Not\A\Real\Provider;
use Webware\ProviderOrdering\Attribute\LoadAfter;

/** Names a provider that is deliberately not installed. */
#[LoadAfter(Provider::class)]
final class DanglingProvider
{
    public function __invoke(): array
    {
        return [];
    }
}
