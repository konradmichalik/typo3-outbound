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
use Symfony\Component\HttpClient\HttpClient;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Log\LogManagerInterface;

use function array_filter;
use function filter_var;
use function implode;
use function is_array;
use function is_dir;
use function is_string;

/**
 * SymfonyTransportFactory.
 *
 * Applies the proxy, the TLS options and the User-Agent TYPO3's own requests use to
 * the outbound transport. The proxy is trusted by the private network block. Symfony
 * HttpClient takes one proxy for all schemes, so of the array form https wins.
 *
 * `verify: false` is not taken over, because the transport sets `verify_peer` per
 * request from the connection. It is only warned about outside Development.
 *
 * @internal
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final class SymfonyTransportFactory
{
    public static function create(LogManagerInterface $logManager): SymfonyTransport
    {
        if (false === self::verify() && !Environment::getContext()->isDevelopment()) {
            $logManager->getLogger(self::class)->warning(
                'HTTP.verify is false and is ignored by Outbound: TLS verification stays on. Use verifyTls: false on a #[Connection] in the Development context, or a CA bundle path in HTTP.verify.',
            );
        }

        return SymfonyTransport::fromClient(HttpClient::create(self::clientOptions()), ...self::arguments());
    }

    /**
     * Client defaults from `HTTP`: `verify` as CA bundle path, `cert`, `ssl_key` and the
     * User-Agent. The password of `cert` or `ssl_key` is passed on, never logged.
     *
     * @return array{cafile?: string, capath?: string, local_cert?: string, local_pk?: string, passphrase?: string, headers?: array{User-Agent: string}}
     */
    public static function clientOptions(): array
    {
        $http = self::http();
        $options = [];

        $verify = self::verify();
        if (is_string($verify)) {
            $options[is_dir($verify) ? 'capath' : 'cafile'] = $verify;
        }

        [$cert, $certPassword] = self::pathAndPassword($http['cert'] ?? null);
        [$key, $keyPassword] = self::pathAndPassword($http['ssl_key'] ?? null);
        if (null !== $cert) {
            $options['local_cert'] = $cert;
        }
        if (null !== $key) {
            $options['local_pk'] = $key;
        }
        $passphrase = $keyPassword ?? $certPassword;
        if (null !== $passphrase) {
            $options['passphrase'] = $passphrase;
        }

        $headers = $http['headers'] ?? null;
        $userAgent = is_array($headers) ? self::filled($headers['User-Agent'] ?? null) : null;
        if (null !== $userAgent) {
            $options['headers'] = ['User-Agent' => $userAgent];
        }

        return $options;
    }

    /**
     * Empty values are dropped by SymfonyTransport::create().
     *
     * @return array{0: string|null, 1: string|null} proxy and no_proxy
     */
    public static function arguments(): array
    {
        $proxy = self::http()['proxy'] ?? null;

        if (!is_array($proxy)) {
            return [is_string($proxy) ? $proxy : null, null];
        }

        $url = $proxy['https'] ?? $proxy['http'] ?? null;
        $hosts = is_array($proxy['no'] ?? null) ? array_filter($proxy['no'], static fn (mixed $host): bool => is_string($host) && '' !== $host) : [];

        return [is_string($url) ? $url : null, implode(',', $hosts)];
    }

    /**
     * Like TYPO3's Guzzle client factory: boolean strings such as '0' or 'false' are booleans.
     */
    private static function verify(): bool|string|null
    {
        $verify = self::http()['verify'] ?? null;
        if (null === $verify) {
            return null;
        }

        return filter_var($verify, \FILTER_VALIDATE_BOOLEAN, \FILTER_NULL_ON_FAILURE) ?? self::filled($verify);
    }

    /**
     * @return array<mixed>
     */
    private static function http(): array
    {
        $confVars = $GLOBALS['TYPO3_CONF_VARS'] ?? null;
        $http = is_array($confVars) ? $confVars['HTTP'] ?? null : null;

        return is_array($http) ? $http : [];
    }

    /**
     * @return array{0: string|null, 1: string|null} path and password, Guzzle accepts both as `path` or `[path, password]`
     */
    private static function pathAndPassword(mixed $value): array
    {
        if (is_array($value)) {
            return [self::filled($value[0] ?? null), self::filled($value[1] ?? null)];
        }

        return [self::filled($value), null];
    }

    private static function filled(mixed $value): ?string
    {
        return is_string($value) && '' !== $value ? $value : null;
    }
}
