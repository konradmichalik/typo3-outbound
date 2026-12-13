<div align="center">

![Extension icon](Resources/Public/Icons/Extension.png)

# TYPO3 extension `typo3_outbound`

[![Latest Stable Version](https://typo3-badges.dev/badge/typo3_outbound/version/shields.svg)](https://extensions.typo3.org/extension/typo3_outbound)
[![Supported TYPO3 versions](https://typo3-badges.dev/badge/typo3_outbound/typo3/shields.svg)](https://extensions.typo3.org/extension/typo3_outbound)
[![Supported PHP Versions](https://img.shields.io/packagist/dependency-v/konradmichalik/typo3-outbound/php?logo=php)](https://packagist.org/packages/konradmichalik/typo3-outbound)
[![Coverage](https://coveralls.io/repos/github/konradmichalik/typo3-outbound/badge.svg?branch=main)](https://coveralls.io/github/konradmichalik/typo3-outbound)
[![CGL](https://img.shields.io/github/actions/workflow/status/konradmichalik/typo3-outbound/cgl.yml?label=cgl&logo=github)](https://github.com/konradmichalik/typo3-outbound/actions/workflows/cgl.yml)
[![Tests](https://img.shields.io/github/actions/workflow/status/konradmichalik/typo3-outbound/tests.yml?label=tests&logo=github)](https://github.com/konradmichalik/typo3-outbound/actions/workflows/tests.yml)
[![License](https://poser.pugx.org/konradmichalik/typo3-outbound/license)](LICENSE.md)

</div>

This extension builds on the framework-agnostic core [`konradmichalik/php-outbound`](https://github.com/konradmichalik/php-outbound) and lets you describe **external APIs as PHP interfaces with attributes** and generates the implementation. Your code calls methods and receives typed objects, without HTTP code of its own.

The goal is to replace the hand-written service wrapper per API: you declare what an API offers, and timeouts, retries, caching and security come as safe defaults.

*Outbound* as in outgoing requests: your site calls the API.

> [!WARNING]
> This extension is at an early stage. Attributes and APIs may still change before 1.0, so try it in a pilot before relying on it in production.

## ✨ Features

- [**Less code per API**](https://github.com/konradmichalik/php-outbound/blob/main/docs/usage/endpoints.md): one interface method per endpoint and typed DTOs instead of request classes and HTTP plumbing
- [**Fast pages**](https://github.com/konradmichalik/php-outbound/blob/main/docs/usage/features.md#caching): responses are cached and tied to the page cache, and a write can clear the pages showing the changed data
- [**Pages keep rendering when an API fails**](https://github.com/konradmichalik/php-outbound/blob/main/docs/usage/features.md#timeouts-and-retries): short timeouts, safe retries, a circuit breaker and, if you allow it, stale data to bridge an outage
- [**Secure by default**](https://github.com/konradmichalik/php-outbound/blob/main/docs/background.md#security-model): HTTPS only, allowed hosts, private networks blocked, secrets from the environment and redacted logs
- [**Made for TYPO3**](docs/configuration.md): per-site credentials from site settings, the caching framework and console commands to inspect and call every endpoint
- [**Quick start from OpenAPI**](docs/reference.md#outboundgenerate): interfaces and DTOs generated from an OpenAPI document or a sample response
- [**Tests without network**](docs/usage.md#test-with-mocks): mocks by endpoint instead of URL, in unit and functional tests

## 🔥 Installation

### Requirements

* TYPO3 13.4 LTS or 14.x
* PHP 8.2, 8.3, 8.4, or 8.5

### Composer

[![Packagist](https://img.shields.io/packagist/v/konradmichalik/typo3-outbound?label=version&logo=packagist)](https://packagist.org/packages/konradmichalik/typo3-outbound)
[![Packagist Downloads](https://img.shields.io/packagist/dt/konradmichalik/typo3-outbound?color=brightgreen)](https://packagist.org/packages/konradmichalik/typo3-outbound)

```bash
composer require konradmichalik/typo3-outbound
```

### TER

[![TER downloads](https://typo3-badges.dev/badge/typo3_outbound/downloads/shields.svg)](https://extensions.typo3.org/extension/typo3_outbound)

Download the zip file from [TYPO3 extension repository (TER)](https://extensions.typo3.org/extension/typo3_outbound).

## 🚀 Quick start

Declare the API as an interface carrying `#[Connection]` and annotate a method with an HTTP verb:

```php
use KonradMichalik\Outbound\Attribute\{Connection, Get};

#[Connection(baseUri: 'https://api.weather.example.com')]
interface WeatherApi
{
    /** @return array{city: string, temperature: float} */
    #[Get('/forecast/{city}')]
    public function forecast(string $city): array;
}
```

Inject the interface wherever you need it and call the method:

```php
final readonly class ForecastService
{
    public function __construct(private WeatherApi $weather) {}

    public function temperatureIn(string $city): float
    {
        return $this->weather->forecast($city)['temperature'];
    }
}
```

That's it: `temperatureIn('Dresden')` sends `GET https://api.weather.example.com/forecast/Dresden`, checks the JSON response against the declared shape and reads its `temperature`. For larger responses, return a DTO class instead of an array shape. Every interface with `#[Connection]` or `#[Resource]` that your `Configuration/Services.yaml` resource covers becomes a service.

Everything else is opt-in on top of that: resources, settings per site, DTOs, retries and caching, all declared with attributes. See [Defining endpoints](https://github.com/konradmichalik/php-outbound/blob/main/docs/usage/endpoints.md) and [Features](https://github.com/konradmichalik/php-outbound/blob/main/docs/usage/features.md).

## 📚 Documentation

Full documentation lives in [`docs/`](docs/README.md). Declaring APIs and their behaviour is not specific to TYPO3 and is documented in the core package [`konradmichalik/php-outbound`](https://github.com/konradmichalik/php-outbound): [Defining endpoints](https://github.com/konradmichalik/php-outbound/blob/main/docs/usage/endpoints.md), [Features](https://github.com/konradmichalik/php-outbound/blob/main/docs/usage/features.md), [Attributes](https://github.com/konradmichalik/php-outbound/blob/main/docs/reference/attributes.md), and [architecture and security model](https://github.com/konradmichalik/php-outbound/blob/main/docs/background.md).

| Chapter | What's inside |
| --- | --- |
| [Usage](docs/usage.md) | Registering API interfaces, calling them outside a request, testing with mocks, replacing a service wrapper |
| [Configuration](docs/configuration.md) | Extension configuration, proxy and caches |
| [Reference](docs/reference.md) | The console commands |
| [Migration](docs/migration.md) | Upgrading from 0.1 to 0.2 |
| [Background](docs/background.md) | Performance in TYPO3 |

> [!TIP]
> Offering endpoints instead of consuming them? <img src="https://github.com/konradmichalik/typo3-routing/raw/main/Resources/Public/Icons/Extension.png?raw=true" width="16" height="16" alt=""> [`typo3-routing`](https://github.com/konradmichalik/typo3-routing) declares frontend endpoints with a `#[Route]` attribute on a controller method.

## 🧑‍💻 Contributing

Please have a look at [`CONTRIBUTING.md`](CONTRIBUTING.md).

## ⭐ License

This project is licensed under [GNU General Public License 2.0 (or later)](LICENSE.md).
