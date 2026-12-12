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

/** Exposes a fixed config so an end-to-end merge can be asserted. */
#[LoadAfter(PlainProvider::class)]
final class ConfigProvider
{
    /** @param array<array-key, mixed> $config */
    public function __construct(
        private array $config = [],
    ) {}

    /** @return array<array-key, mixed> */
    public function __invoke(): array
    {
        return $this->config;
    }
}
