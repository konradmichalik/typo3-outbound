# Documentation

Running php-outbound in TYPO3. Declaring APIs and their behaviour is not specific to TYPO3 and is documented in the core package [`konradmichalik/php-outbound`](https://github.com/konradmichalik/php-outbound): [Defining endpoints](https://github.com/konradmichalik/php-outbound/blob/main/docs/usage/endpoints.md), [Features](https://github.com/konradmichalik/php-outbound/blob/main/docs/usage/features.md), [Attributes](https://github.com/konradmichalik/php-outbound/blob/main/docs/reference/attributes.md), and [architecture and security model](https://github.com/konradmichalik/php-outbound/blob/main/docs/background.md).

| Chapter | What's inside |
| --- | --- |
| [Usage](usage.md) | Registering API interfaces, calling them outside a request, testing with mocks, replacing a service wrapper |
| [Configuration](configuration.md) | Extension configuration, proxy and caches |
| [Reference](reference.md) | The console commands |
| [Migration](migration.md) | Upgrading from 0.1 to 0.2 |
| [Background](background.md) | Performance in TYPO3 |

`Build/verify.sh` runs every check that needs DDEV, a database or network access, see [CONTRIBUTING.md](../CONTRIBUTING.md#full-verification).
