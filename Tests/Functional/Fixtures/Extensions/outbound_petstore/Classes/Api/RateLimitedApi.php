<?php

declare(strict_types=1);

/*
 * This file is part of the "typo3_outbound" TYPO3 CMS extension.
 *
 * (c) 2026 Konrad Michalik <hej@konradmichalik.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KonradMichalik\OutboundPetstore\Api;

use KonradMichalik\Outbound\Attribute\{Connection, Get, RateLimit};

/**
 * Connection of its own with a local rate limit of one call per hour, to show that
 * the limit is shared between requests through the state store of the extension.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
#[Connection(baseUri: 'https://petstore3.swagger.io/api/v3')]
#[RateLimit(limit: 1, per: '1 hour')]
interface RateLimitedApi
{
    /** @return array<string, int> */
    #[Get('/store/inventory')]
    public function inventory(): array;
}
