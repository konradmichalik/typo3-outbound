# AGENTS.md

Guidance for coding agents working in this repository.

## Project overview

TYPO3 extension `typo3_outbound` (`konradmichalik/typo3-outbound`): the TYPO3 integration of the framework-agnostic core [`konradmichalik/php-outbound`](https://github.com/konradmichalik/php-outbound) (namespace `KonradMichalik\Outbound\`, MIT, own repository). External APIs are declared as PHP interfaces with attributes; the core generates proxies and runs the resilience, caching and safety runtime, this extension wires it into TYPO3.

- Extension key: `typo3_outbound`
- Namespace: `KonradMichalik\Typo3Outbound\`
- Supported PHP and TYPO3 versions: `require` in `composer.json`. PHP 8.6 is not released for this extension yet, the CI matrix stops at 8.5
- Core dependency: `konradmichalik/php-outbound` with a caret on `0.x`, so every core minor is an explicit opt-in. A change that touches both packages needs a core release first

## Structure

- `Classes/`: adapters to TYPO3, each implementing an interface of the core, grouped like the core's directories:
  - `Cache/`: `CacheResponseCache`, `CacheManagerInvalidator`, `LockFactoryCacheLock`, `PageCacheTagReporter`
  - `Resilience/`: `CacheStateStore` (state of the circuit breaker and the local rate limit)
  - `Context/`: `RequestContext` (call context and scope runner), `Typo3ExecutionContext`
  - `Proxy/`: `PhpCacheProxyStore`
  - `Mapping/`: `ValinorCacheFactory`
  - `Transport/`: `SymfonyTransportFactory` (proxy, `verify` as CA bundle, `cert`, `ssl_key` and the User-Agent from `TYPO3_CONF_VARS['HTTP']`; `verify: false` is only reported, because the core sets `verify_peer` per call)
  - `Configuration/`: `Configuration` (cache registration), `SettingsFactory` (extension configuration)
  - `Middleware/RequestContextMiddleware`: hands the current request to `RequestContext`
  - `Observer/CallCollector`: the `CallObserver` when `typo3/cms-adminpanel` is installed (aliased in `Services.php`), keeps the calls of a web request in the Development context
  - `AdminPanel/OutboundCalls`: Admin Panel submodule below Debug that lists them; registered in `Services.php` only when `typo3/cms-adminpanel` (suggested) is installed
- `Configuration/Services.php`: registers the core services (its location comes from the autoloader, because it differs between Composer and the vendor bundle of classic mode) and the compiler pass; loaded before `Services.yaml`, whose explicit definitions override
- `Configuration/Services.yaml`: wiring of the TYPO3 adapters, caches and console commands
- `Tests/Functional/Fixtures/Extensions/outbound_petstore/`: self-contained fixture extension: Petstore interfaces (`KonradMichalik\OutboundPetstore\Api`), DTOs, responses, mock transport and an Extbase plugin as TYPO3 frontend; installed as sitepackage by DDEV. `Api`, `Dto`, `Transport` and `Resources/Private/Responses` are a derived copy of `tests/src/Fixtures/Petstore` in the core, because `Tests/` is not part of the Composer dist. `Api/RateLimitedApi` and the plugin action `limited` are additions of this extension, they show the rate limit shared between requests
- `Tests/Acceptance/Fixtures/`: DDEV install fixtures (site config with the Petstore site set)
- `docs/`: TYPO3-specific documentation on the repo-docs chapter catalog, indexed in `docs/README.md`. Attributes and runtime behaviour are documented in the core package; link there instead of repeating them. Update the matching page in the same commit as the change

Gotchas:

- The core is bundled into the TER artefact by `typo3-vendor-bundler` (`autoload.enabled: true`). `Resources/Private/Libs/composer.json` is maintained by hand until [typo3-vendor-bundler#130](https://github.com/eliashaeussler/typo3-vendor-bundler/pull/130) is released, then delete it. `symfony/http-foundation` is `7.99.0` there instead of `*`, because `*` matches the `<6.4` conflict of `symfony/http-client`. The `platform.php` pin of `8.2` there keeps the bundle on Symfony 7.4, because the bundler runs on the local PHP and would otherwise resolve Symfony 8 and newer `sebastian/diff`, which do not run on PHP 8.2 and 8.3. After changing requirements, sync its `require` with the root `composer.json` (and its `provide` when the supported TYPO3 versions change), run `composer bundle -v`, then remove `Resources/Private/Libs/vendor` and restore the `composer.json` the command rewrote
- `Services.php` loads before `Services.yaml`; definitions in `Services.yaml` for a core class replace the ones from the resource scan

## Development commands

Requires [DDEV](https://ddev.readthedocs.io/en/stable/) with the add-on [ddev-typo3-multi-version-extension](https://github.com/konradmichalik/ddev-typo3-multi-version-extension) (0.5.0, files under `.ddev/` marked `#ddev-generated` are managed by it).

```bash
ddev start
ddev install all              # TYPO3 13 and 14 under .Build/<version>
ddev 14 typo3 outbound:debug  # TYPO3 CLI in one instance
```

The instances include EXT:adminpanel (`ADDITIONAL_PACKAGES` in `.ddev/.setup/project.sh`); the Petstore fixture enables it for every backend user (`Configuration/user.tsconfig`, `config.admPanel` in its site set). Log in, open a frontend page and read the calls under Debug > Outbound calls.

Quality tools live in `Tests/CGL/`, invoked via `ddev composer cgl` (lint including language files and EditorConfig for the whole repository, fix, sca, analyze, migration). Exceptions go below the marked line in `Tests/CGL/phpstan.neon` with a comment, the baseline is a last resort. PHPStan runs on level max; `Tests/CGL/phpstan-baseline.neon` holds the assignment by reference in `Configuration.php`, which is follow-up work. `composer cgl sca` also runs the dead code detector with the TYPO3 entry points of `konradmichalik/phpstan-typo3-dead-code`; it needs `--autoload-file=../../vendor/autoload.php`, which the script already passes.

## Testing

```bash
ddev composer test             # unit and functional tests
ddev composer test:functional  # functional tests only, SQLite unless typo3DatabaseDriver is set
ddev composer test:coverage    # merged coverage (pcov)
Build/verify.sh                # all checks needing DDEV, a database or network, with summary
```

- Exception codes of the `1794700xxx` range are shared with the core; `ExceptionCodeUniquenessTest` checks the extension and the installed core together. Exceptions thrown only inside tests use a code outside that range, such as a timestamp, so they never collide with the core
- Both `phpunit*.xml` fail on warnings and risky tests. Functional tests use SQLite unless `typo3DatabaseDriver` is set in the environment
- Global state in tests (`$GLOBALS`, `Environment`, env vars) is set with the attributes of [`konradmichalik/ttt`](https://github.com/konradmichalik/ttt) (`#[WithGlobal]`, `#[WithEnvironment]`, ...), registered in both `phpunit*.xml`, instead of `setUp()`/`tearDown()` or separate processes
- `declare(strict_types=1)` everywhere, `final readonly` where sensible

CI runs the reusable `tests-typo3` workflow on the PHP and TYPO3 versions in `.github/workflows/tests.yml`, with highest and lowest dependencies, plus CGL (PHPStan against the locked TYPO3 14.3 and, with `Tests/CGL/phpstan.typo3-13.neon`, against 13.4), a security workflow and OpenSSF Scorecard.

Translation files and keys are checked by `ddev composer lint:translations` (`move-elevator/typo3-translation-validator`, validation errors, orphans and missing references fail the run). The validator is not in `composer.json`: `.github/workflows/translations.yml` calls the reusable translations workflow, which installs it in CI. Locally add it first with `ddev composer config allow-plugins.move-elevator/composer-translation-validator true` and `ddev composer require --dev move-elevator/typo3-translation-validator`, and restore `composer.json` and `composer.lock` afterwards.

## Code style and static analysis

- PHP CS Fixer with `konradmichalik/php-cs-fixer-preset` (`Tests/CGL/.php-cs-fixer.php`). It generates the license header, run `ddev composer cgl fix:php`
- PHPStan level max with `konradmichalik/phpstan-typo3-preset` (`Tests/CGL/phpstan.neon`). Exceptions go below the marked line with a comment, the baseline is a last resort
- Dead code detection runs inside `sca`. Usages in tests do not count. Public API that nothing in the repository calls needs `@api`
- The ttt rule `ttt.directGlobalState` flags direct changes of `$GLOBALS`, `putenv()` and singletons in tests
- Read the current time from the injected `Context`. `time()`, `date()` without a timestamp and `new DateTimeImmutable()` without an argument are disallowed in `Classes/`
- Exception codes are checked by `konradmichalik/phpstan-exception-codes`: every `throw` needs a code between `1000000000` and `2147483647`, and a code is thrown in one place only
- `Tests/CGL/` has its own `composer.lock`, updated by Renovate, so tool releases only reach CI through a Renovate PR

## Git workflow

- Commit format: `<type>: <description>` with type one of feat, fix, refactor, docs, test, chore, perf, ci
- The type is mandatory on commits and on PR titles. `.github/workflows/pr-labels.yml` turns it into a label and `.github/release.yml` sorts the generated release notes by it: `feat` and `perf` are Improved, `fix` is Fixed, `docs` is Documentation, `chore(deps)` is Dependencies, `refactor`, `test`, `ci` and `chore` are Changed. Other types end up in Other changes. The scope `security` (`fix(security):`) marks a security fix, a `!` (`feat!:`) a breaking change
- No co-author trailers
