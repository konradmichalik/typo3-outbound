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

namespace KonradMichalik\Typo3Outbound\Transport;

use KonradMichalik\Outbound\Transport\SymfonyTransport;

use function array_filter;
use function implode;
use function is_array;
use function is_string;

/**
 * SymfonyTransportFactory.
 *
 * Applies the proxy TYPO3's own requests use to the outbound transport, where it
 * is trusted by the private network block. Symfony HttpClient takes one proxy for
 * all schemes, so of the array form https wins.
 *
 * @internal
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final class SymfonyTransportFactory
{
    public static function create(): SymfonyTransport
    {
        return SymfonyTransport::create(...self::arguments());
    }

    /**
     * Empty values are dropped by SymfonyTransport::create().
     *
     * @return array{0: string|null, 1: string|null} proxy and no_proxy
     */
    public static function arguments(): array
    {
        $confVars = $GLOBALS['TYPO3_CONF_VARS'] ?? null;
        $http = is_array($confVars) ? $confVars['HTTP'] ?? null : null;
        $proxy = is_array($http) ? $http['proxy'] ?? null : null;

        if (!is_array($proxy)) {
            return [is_string($proxy) ? $proxy : null, null];
        }

        $url = $proxy['https'] ?? $proxy['http'] ?? null;
        $hosts = is_array($proxy['no'] ?? null) ? array_filter($proxy['no'], static fn (mixed $host): bool => is_string($host) && '' !== $host) : [];

        return [is_string($url) ? $url : null, implode(',', $hosts)];
    }
}
