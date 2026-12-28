# Migration

What changes between versions and how to update your code.

## Upgrading to php-outbound 0.9

The extension requires `konradmichalik/php-outbound` `^0.9`. Every `Secret` needs a prefix, and the environment variable its site setting names must start with it: `new Secret('courses.token', prefix: 'COURSES_')` accepts `courses.token: 'env:COURSES_TOKEN'` and rejects `env:DATABASE_URL`. A `Secret` is no longer read from `$_SERVER`, so a variable has to be a real environment variable or be in `$_ENV`. The upgrade chapter of the core lists the details: [Upgrading from 0.8 to 0.9](https://github.com/konradmichalik/php-outbound/blob/0.9.0/docs/migration.md#upgrading-from-08-to-09).

Add `prefix:` to every `Secret` in your API interfaces, or regenerate clients written by `outbound:spec:generate`, which derives the prefix from the connection name. Rename variables that do not start with the prefix, then flush all caches. The prefix separates APIs, not sites: a site setting can still name the variable another site uses for the same API.

An exception thrown in the constructor of a response DTO now reaches the caller as `ApiMappingFailed` with code `1794700369`, not as the original exception. Catch that instead of your own exception type around the API call.

## Upgrading to php-outbound 0.8

The extension requires `konradmichalik/php-outbound` `^0.8`. Two declarations that were accepted but could not take effect now fail the container build: a `#[Paginate]` parameter the chosen style never reads, and two `#[OnStatus]` for the same status on one endpoint. The upgrade chapter of the core lists both: [Upgrading from 0.7 to 0.8](https://github.com/konradmichalik/php-outbound/blob/0.8.0/docs/migration.md#upgrading-from-07-to-08). Run `outbound:lint` or flush all caches once after the update.

Custom implementations of `ResponseCache::set()` and `CacheTagReporter::report()` should rename the `$lifetime` parameter to `$ttl`, because callers may pass it by name.

## Upgrading to php-outbound 0.7

The extension requires `konradmichalik/php-outbound` `^0.7`, which renames attributes, options and commands. The upgrade chapter of the core lists every renamed name: [Upgrading from 0.6 to 0.7](https://github.com/konradmichalik/php-outbound/blob/0.7.0/docs/migration.md#upgrading-from-06-to-07). Search your code for the names in its "Before" columns, then run `outbound:lint` and flush all caches.

What changes in the extension itself:

| Before | After |
| --- | --- |
| `outbound:generate --from=<spec> --name=<name>` | `outbound:spec:generate <name> --spec=<spec>` |
| `outbound:make:dto --from=<json>`, `--camel` | `outbound:make:dto --sample=<json>`, `--key-case=camel` |
| `symfony/rate-limiter` required, rate limit kept by the extension | not required, the local rate limit lives in the `outbound_state` cache |
| `sebastian/diff` bundled with the core | only needed for `outbound:spec:generate --diff`, require it in your project |

The rate limit counters of the old version are not read anymore, so the first window after the update starts empty.

## Upgrading from 0.1 to 0.2

The framework-agnostic parts moved into the package [`konradmichalik/php-outbound`](https://github.com/konradmichalik/php-outbound), which this extension now requires. Composer installs it with the extension, and the TER artefact bundles it. The classes of 0.1 are not aliased.

| 0.1 | 0.2 |
|-----|-----|
| `KonradMichalik\Typo3Outbound\{Attribute, Auth, Cache, Codegen, Command, Context, DependencyInjection, Enum, Exception, Format, Http, Mapping, Metadata, Proxy, Resilience, Runtime, Support, Testing, Transport, Value}\…`, except the TYPO3 adapters below | `KonradMichalik\Outbound\…` |
| `KonradMichalik\Typo3Outbound\Outbound` | `KonradMichalik\Outbound\Outbound` |
| `KonradMichalik\Typo3Outbound\Value\SiteSetting` | `KonradMichalik\Outbound\Value\Setting` |
| `CallContext::siteIdentifier()` | `CallContext::scope()`, only relevant for your own `CallContext` implementations |
| `StaticCallContext(site: …)` | `StaticCallContext(scope: …)` |
| `KonradMichalik\Typo3Outbound\Typo3\RequestContext` and the other adapters | `KonradMichalik\Typo3Outbound\Context\RequestContext`; the adapters now live in `Cache`, `Configuration`, `Context`, `Mapping`, `Middleware`, `Proxy`, `Resilience` and `Transport` below `KonradMichalik\Typo3Outbound` |
| `outbound:call … --site=main` | `outbound:call … --scope=main` |

Exception codes, attributes and their parameters stay the same. Replace the namespaces with a search and replace over your code, then flush all caches so the generated proxies and the container are rebuilt.
