# Configuration

The extension configuration holds global defaults only. Values of a connection live on its interface and come from environment variables or site settings, see [Configuration](https://github.com/konradmichalik/php-outbound/blob/main/docs/configuration.md) in the core.

| Setting | Type | Default | Meaning |
| --- | --- | --- | --- |
| [`webTimeout`](#webtimeout) | `float` | 3 | Total duration of one attempt in a web request (Symfony `max_duration`) |
| [`cliTimeout`](#clitimeout) | `float` | 30 | Total duration of one attempt in CLI, Scheduler and Messenger |
| [`webBudget`](#webbudget) | `float` | 8 | Time all outbound calls of one web request may take together, retries included |
| [`webRetryAfterCap`](#webretryaftercap) | `float` | 1 | A `Retry-After` header asking for longer than this in a web request fails the call instead of blocking the page |
| [`cliRetryAfterCap`](#cliretryaftercap) | `float` | 60 | The same cap for CLI, Scheduler and Messenger |
| [`maxResponseBytes`](#maxresponsebytes) | `int` | 5242880 (5 MB) | Responses above this size are aborted |
| [Proxy](#proxy) | `TYPO3_CONF_VARS` | none | Proxy for every outbound call |
| [Caches](#caches) | caching framework | database, file for proxies | Response bodies, shared state, proxy code |

Set them in the Install Tool under *Settings > Extension Configuration > typo3_outbound*, or in `config/system/additional.php`. Durations are in seconds. A value that is not a positive number falls back to the default; `maxResponseBytes` needs a whole number.

## `webTimeout`

Total duration of one attempt in a web request (Symfony `max_duration`). `#[Timeout]` on an endpoint, resource or connection overrides it; it never exceeds the remaining `webBudget`.

| Type | Default |
| --- | --- |
| `float` | 3 |

```php
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['typo3_outbound']['webTimeout'] = 5;
```

## `cliTimeout`

Total duration of one attempt in CLI (Scheduler, Messenger consumers). `#[Timeout]` overrides it too.

| Type | Default |
| --- | --- |
| `float` | 30 |

```php
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['typo3_outbound']['cliTimeout'] = 120;
```

## `webBudget`

Time all outbound calls of one web request may take together, retries included.

| Type | Default |
| --- | --- |
| `float` | 8 |

```php
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['typo3_outbound']['webBudget'] = 4;
```

## `webRetryAfterCap`

A `Retry-After` header asking for longer than this in a web request fails the call instead of blocking the page. It also caps the backoff delay between retries.

| Type | Default |
| --- | --- |
| `float` | 1 |

```php
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['typo3_outbound']['webRetryAfterCap'] = 2;
```

## `cliRetryAfterCap`

The same cap for CLI (Scheduler, Messenger consumers).

| Type | Default |
| --- | --- |
| `float` | 60 |

```php
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['typo3_outbound']['cliRetryAfterCap'] = 300;
```

## `maxResponseBytes`

Responses above this size are aborted. A connection's `maxResponseBytes` overrides it.

| Type | Default |
| --- | --- |
| `int` | 5242880 (5 MB) |

```php
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['typo3_outbound']['maxResponseBytes'] = 10485760;
```

## Proxy

Outbound calls use the proxy from `$GLOBALS['TYPO3_CONF_VARS']['HTTP']['proxy']`, like TYPO3's own requests. A string applies to every call. Of the array form, `https` is used if set, otherwise `http`, for all schemes, since Symfony HttpClient takes a single proxy; the `no` list becomes the hosts that bypass it. Without the setting, the `http_proxy`, `https_proxy` and `no_proxy` environment variables apply as before.

A proxy configured here is trusted by the private network block, so it may have a private address, as an internal proxy usually does. Every other private address stays blocked, hosts from `no` included. Behind a proxy there is no protection against DNS rebinding, because the proxy resolves the name; deny private destinations at the proxy. A proxy set only through the `HTTPS_PROXY` environment variable is not trusted, so a private one fails every call, and `outbound:lint` warns about that variable only, not about the TYPO3 setting.

## TLS options and User-Agent

Besides the proxy, Outbound takes these `$GLOBALS['TYPO3_CONF_VARS']['HTTP']` options over from TYPO3's own requests:

| Option | Taken over as | Note |
| --- | --- | --- |
| `proxy` | `proxy`, `no_proxy` | See above |
| `verify` as path | `cafile`, or `capath` for a directory | CA bundle for TLS-inspecting proxies or an internal CA. Boolean strings such as `'1'` or `'0'` count as booleans, like in TYPO3 |
| `verify` as `true` | none | Verification is on anyway |
| `cert` as path or `[path, password]` | `local_cert`, `passphrase` | Client certificate |
| `ssl_key` as path or `[path, password]` | `local_pk`, `passphrase` | Private key of the client certificate. Symfony has one passphrase, so the password of `ssl_key` wins over the one of `cert` |
| `headers.User-Agent` | `User-Agent` header | Other headers are not taken over |

Not taken over:

| Option | Reason |
| --- | --- |
| `verify: false` | Outbound sets `verify_peer` and `verify_host` per call from the connection, so a client default cannot switch verification off. Use `verifyTls: false` on a `#[Connection]`, which only takes effect in the Development context. Outside Development a warning is logged by `SymfonyTransportFactory`, without any value; in Development the setting is ignored silently |
| `timeout`, `connect_timeout` | TYPO3 defaults to no timeout; Outbound keeps its own limits (`#[Timeout]`) |
| `allow_redirects` | Outbound never follows redirects (`max_redirects` is `0` on every call), so a redirect target cannot bypass the private network block |
| `handler` | Guzzle middleware has no counterpart in Symfony HttpClient |

Passwords and paths are handed to the client only; they are not logged and not part of exception messages.

## Caches

| Cache | Content | Group |
|-------|---------|-------|
| `outbound` | response bodies | pages, all |
| `outbound_state` | breaker, quotas, tokens, ETags, rate limiter | system |
| `outbound_proxies` | generated proxy code | system |

`outbound` and `outbound_state` default to the database backend, `outbound_proxies` to the file backend. Reconfigure any of them in `config/system/additional.php`.

Fetched OAuth and login tokens in `outbound_state` are stored in plain text in the configured backend. With the default database backend they sit in `cache_outbound_state` and end up in database dumps and backups. Exclude that table from dumps that leave the server, or point `outbound_state` to another backend such as Redis. `Configuration::registerCaches()` only fills in a cache that is not configured yet, so a configuration in `config/system/additional.php` stays as it is.

Use a shared backend such as Redis for `outbound_state` on multi-server setups. The miss lock uses TYPO3's locking API; its file and semaphore strategies only coordinate processes on one server.
