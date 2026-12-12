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

/** The direction of an ordering declaration. */
enum Relation
{
    /** The provider must be merged after the target. */
    case After;

    /** The provider must be merged before the target. */
    case Before;
}
