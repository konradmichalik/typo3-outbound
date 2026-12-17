# Reference

The console commands the extension registers in TYPO3. Attributes and authentication are documented in the core: [Attributes](https://github.com/konradmichalik/php-outbound/blob/main/docs/reference/attributes.md) and [Authentication](https://github.com/konradmichalik/php-outbound/blob/main/docs/reference/auth.md).

| Command | Purpose |
| --- | --- |
| [`outbound:debug`](#outbounddebug) | List connections and endpoints with their effective configuration, and where each setting comes from |
| [`outbound:lint`](#outboundlint) | Audit API declarations for likely mistakes the container build accepts |
| [`outbound:call`](#outboundcall) | Call an endpoint, or show the redacted request with `--dry-run` |
| [`outbound:health`](#outboundhealth) | Run all `#[HealthCheck]` endpoints and report deprecations; exit code 1 on failure |
| [`outbound:cache:flush`](#outboundcacheflush) | Flush the cached responses of a connection and the pages that rendered its data |
| [`outbound:make:dto`](#outboundmakedto) | Generate DTO scaffolds from a sample response |
| [`outbound:spec:generate`](#outboundspecgenerate) | Generate interfaces and DTOs from an OpenAPI document |
| [`outbound:spec:check`](#outboundspeccheck) | Compare a connection with its OpenAPI document and report drift; exit code 1 on findings of the `--fail-on` level |

Each command explains its arguments, examples and exit codes with `--help`, e.g. `vendor/bin/typo3 outbound:call --help`.

## `outbound:debug`

List connections and endpoints with their effective configuration, and where each setting comes from. Arguments and options: [core reference](https://github.com/konradmichalik/php-outbound/blob/main/docs/reference/commands-inspect.md#outbounddebug).

```bash
vendor/bin/typo3 outbound:debug [<connection>] [--format=json]
```

<details>
<summary>Example output for the Petstore fixture, first rows</summary>

```text
$ vendor/bin/typo3 outbound:debug petstore
petstore KonradMichalik\OutboundPetstore\Api\PetstoreApi, base URI https://petstore3.swagger.io/api/v3, auth none, format PlainJson
+-----------------------+--------+------------------------+---------------------------------------------------------+----------------------------+-----------------------------------------------------------------------------+------------------------------------------------------+
| Endpoint              | Method | Path                   | Returns                                                 | Cache                      | Retry                                                                       | Timeout                                              |
+-----------------------+--------+------------------------+---------------------------------------------------------+----------------------------+-----------------------------------------------------------------------------+------------------------------------------------------+
| PetApi::find          | GET    | /pet/{petId}           | mapped KonradMichalik\OutboundPetstore\Dto\PetDto       | 60s (PetApi::find)         | 2x (KonradMichalik\OutboundPetstore\Api\PetstoreApi)                        | 5s (KonradMichalik\OutboundPetstore\Api\PetstoreApi) |
| PetApi::findLater     | GET    | /pet/{petId}           | deferred KonradMichalik\OutboundPetstore\Dto\PetDto     | -                          | 2x (KonradMichalik\OutboundPetstore\Api\PetstoreApi)                        | 5s (KonradMichalik\OutboundPetstore\Api\PetstoreApi) |
| PetApi::findByStatus  | GET    | /pet/findByStatus      | mapped list<KonradMichalik\OutboundPetstore\Dto\PetDto> | 30s (PetApi::findByStatus) | 2x (KonradMichalik\OutboundPetstore\Api\PetstoreApi)                        | 5s (KonradMichalik\OutboundPetstore\Api\PetstoreApi) |
| PetApi::findByTags    | GET    | /pet/findByTags        | mapped list<KonradMichalik\OutboundPetstore\Dto\PetDto> | -                          | 2x (KonradMichalik\OutboundPetstore\Api\PetstoreApi)                        | 5s (KonradMichalik\OutboundPetstore\Api\PetstoreApi) |
```

</details>

## `outbound:lint`

Audit API declarations for likely mistakes the container build accepts. `--strict` exits with 1 on any warning, for CI. Arguments and options: [core reference](https://github.com/konradmichalik/php-outbound/blob/main/docs/reference/commands-inspect.md#outboundlint).

```bash
vendor/bin/typo3 outbound:lint [--strict]
```

<details>
<summary>Example output for the Petstore fixture</summary>

```text
$ vendor/bin/typo3 outbound:lint
warning PetApi::add: #[Retry] has no effect, the endpoint is not idempotent. Use idempotencyKey: true or allowNonIdempotent: true if repeating is safe.
1 connections, 14 endpoints, 1 warnings.
```

</details>

## `outbound:call`

Call an endpoint, or show the redacted request with `--dry-run`. Unknown argument names fail. `--scope` selects the site whose settings apply, see [Call an API outside a request](usage.md#call-an-api-outside-a-request). Arguments and options: [core reference](https://github.com/konradmichalik/php-outbound/blob/main/docs/reference/commands-run.md#outboundcall).

```bash
vendor/bin/typo3 outbound:call <endpoint> [<name=value>...] [--scope=SITE] [--dry-run]
```

<details>
<summary>Example output of a dry run</summary>

```text
$ vendor/bin/typo3 outbound:call PetApi::find petId=1 --dry-run
GET https://petstore3.swagger.io/api/v3/pet/1
Accept: application/json, application/problem+json;q=0.9
```

</details>

## `outbound:health`

Run all `#[HealthCheck]` endpoints and report deprecations; exit code 1 on failure. Arguments and options: [core reference](https://github.com/konradmichalik/php-outbound/blob/main/docs/reference/commands-inspect.md#outboundhealth).

```bash
vendor/bin/typo3 outbound:health
```

<details>
<summary>Example output for the Petstore fixture against petstore3.swagger.io</summary>

```text
$ vendor/bin/typo3 outbound:health
ok     StoreApi::inventory (633 ms)
1 health checks, 0 failed.
```

</details>

## `outbound:cache:flush`

Flush the cached responses of a connection and the pages that rendered its data. Arguments and options: [core reference](https://github.com/konradmichalik/php-outbound/blob/main/docs/reference/commands-run.md#outboundcacheflush).

```bash
vendor/bin/typo3 outbound:cache:flush <connection>
```

<details>
<summary>Example output</summary>

```text
$ vendor/bin/typo3 outbound:cache:flush petstore
Flushed tag outbound_petstore.
```

</details>

## `outbound:make:dto`

Generate DTO scaffolds from a sample response. Arguments and options: [core reference](https://github.com/konradmichalik/php-outbound/blob/main/docs/reference/commands-run.md#outboundmakedto).

```bash
vendor/bin/typo3 outbound:make:dto <class> --sample=sample.json --namespace=... --output=...
```

## `outbound:spec:generate`

Generate interfaces and DTOs from an OpenAPI document. Arguments and options: [core reference](https://github.com/konradmichalik/php-outbound/blob/main/docs/reference/generate.md).

```bash
vendor/bin/typo3 outbound:spec:generate <name> --spec=openapi.yaml|https://... --namespace=... --output=...
```

`--diff` shows how existing files differ from what the generator would write. It needs `sebastian/diff`, typically as a dev dependency of the project (`composer require --dev sebastian/diff`). Without it the option ends with exit code 2 and names the package, every other option works. YAML documents are read with `symfony/yaml`, which TYPO3 requires itself. `outbound:spec:check` needs neither package.

## `outbound:spec:check`

Compare the interfaces of one connection with an OpenAPI 3 document and report where they drift apart. Arguments and options: [core reference](https://github.com/konradmichalik/php-outbound/blob/main/docs/reference/spec-check.md).

```bash
vendor/bin/typo3 outbound:spec:check <connection> --spec=openapi.yaml|https://... [--fail-on=breaking|warning|info] [--format=text|json|github|checkstyle]
```
