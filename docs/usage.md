# Usage

Tasks for running php-outbound in TYPO3: registering API interfaces, calling them outside a request, inspecting calls in the Admin Panel, testing and replacing an existing service wrapper. Declaring endpoints and their behaviour is documented in the core: [Defining endpoints](https://github.com/konradmichalik/php-outbound/blob/main/docs/usage/endpoints.md) and [Features](https://github.com/konradmichalik/php-outbound/blob/main/docs/usage/features.md).

## Register API interfaces

Interfaces with `#[Connection]` or `#[Resource]` below your `Services.yaml` resource are registered automatically. Interfaces outside it or in its `exclude` paths need `OutboundServices::discover()` in `Configuration/Services.php`:

```php
use KonradMichalik\Outbound\DependencyInjection\OutboundServices;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $configurator, ContainerBuilder $builder): void {
    OutboundServices::discover($builder, __DIR__.'/../Classes/Api');
};
```

Invalid declarations fail the container build.

## Call an API outside a request

CLI, Scheduler and Messenger have no current site. Select one with `--scope=main` (the site identifier) on `outbound:call`, or in your own code with `withSite()` of the injected `RequestContext`:

```php
$contact = $this->requestContext->withSite('main', fn () => $this->contacts->find(42));
```

## Inspect calls in the Admin Panel

With [EXT:adminpanel](https://docs.typo3.org/c/typo3/cms-adminpanel/main/en-us/) installed, **Debug > Outbound calls** lists every API call made during the current request: endpoint, method and URL, status, duration, retries, cache outcome and error, cache hits included. Content from the page cache made its calls when it was cached and does not show up; uncached parts such as `USER_INT` plugins do.

Calls are recorded in the Development context only and handed to the panel when it renders; with the panel closed they are not shown. Nothing is logged or written elsewhere. The URL comes from the core with the userinfo and sensitive query keys masked, other path and query values are shown as sent, and so are error messages, which can contain personal data. The record fields are documented in the core: [CallObserver](https://github.com/konradmichalik/php-outbound/blob/main/docs/extending.md#callobserver).

## Test with mocks

`MockTransport` answers by endpoint and arguments, never by URL; unexpected calls fail.

In functional tests, `OutboundTestTrait` routes outbound calls to a `MockTransport`, including those of frontend subrequests, once the test calls `mockEndpoint()`. Call it before any code that can call an API, including test setup:

```php
final class ContactControllerTest extends FunctionalTestCase
{
    use OutboundTestTrait;

    #[Test]
    public function showsContact(): void
    {
        $this->mockEndpoint(ContactsApi::class, 'find', ['id' => 42])->respondWithFixture(__DIR__.'/contact.json');
        // execute a frontend request
        $this->assertEndpointCalled(ContactsApi::class, 'find');
    }
}
```

The mock is removed after each test. In unit tests, `Outbound::create()->withTransport($mock)->api(ContactsApi::class)` composes the runtime without a container.

## Replace a service wrapper

Most projects already talk to their APIs through a hand-written service. This guide moves a typical one to typo3-outbound. The example is a course API: one list, one detail endpoint, a bearer token, a cache.

1. **Inventory the calls.** List every URL, method, parameter and response the service uses. `outbound:make:dto` turns a saved response into DTO scaffolds; `outbound:spec:generate` does the whole API if there is an OpenAPI document.
1. **Move configuration.** Base URI into a site setting (`courses.baseUri`), the token into an environment variable referenced by a site setting (`courses.token: 'env:COURSES_TOKEN'`). The variable has to start with the prefix of the `Secret`, here `COURSES_`. Remove both from extension configuration.
1. **Declare connection, resources and DTOs.** Place them below the folder your `Services.yaml` resource covers, not in an `exclude` path, see [Register API interfaces](#register-api-interfaces).
1. **Decide the behaviour per endpoint.** Cache lifetime and tags, `staleOnError`, `#[OnStatus]` for expected statuses, `#[InvalidateCache]` on writes. Run `outbound:debug` to see the effective configuration and `outbound:lint` for likely mistakes.
1. **Replace the service.** Inject the resource interface where the service was used. Keep the old service as a thin adapter for a while if many places use it.
1. **Make failures visible.** Catch `ApiException` (or a specific subclass) where a fallback makes sense; do not swallow errors into empty arrays.
1. **Test by endpoint.** See [Test with mocks](#test-with-mocks).
1. **Check the request and the page.** `outbound:call CoursesApi::list category=yoga --scope=main --dry-run` shows the request with the settings of site `main`; a page using the data must carry the `courses` tag in its page cache entry.

<details>
<summary>Before: a typical hand-written service</summary>

```php
final class CourseService
{
    public function __construct(
        private readonly RequestFactory $requestFactory,
        private readonly FrontendInterface $cache, // injected cache "courses"
        private readonly ExtensionConfiguration $configuration,
        private readonly LoggerInterface $logger,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function courses(string $category): array
    {
        $key = 'courses_'.md5($category);
        if (is_array($cached = $this->cache->get($key))) {
            return $cached;
        }
        $config = $this->configuration->get('my_site');
        try {
            $response = $this->requestFactory->request(
                $config['courseApiUrl'].'/courses?category='.$category,
                'GET',
                ['headers' => ['Authorization' => 'Bearer '.$config['courseApiToken']], 'timeout' => 30],
            );
            $data = json_decode((string) $response->getBody(), true);
        } catch (\Throwable $exception) {
            $this->logger->error('Course API failed: '.$exception->getMessage());

            return [];
        }
        $this->cache->set($key, $data['data'] ?? [], ['courses'], 3600);

        return $data['data'] ?? [];
    }
}
```

Typical problems, all of them easy to miss in review:

- the category is concatenated into the URL without encoding
- the token sits in extension configuration, often committed
- 30 s timeout inside a page request; no retry, or a retry loop that also repeats writes
- the page cache does not know the data; editors flush everything to see changes
- a failure returns `[]`, so the page silently shows "no courses"
- arrays all the way down; a renamed field breaks the template, not the code
- tests need a real API or a mocked Guzzle stack

</details>

<details>
<summary>After: connection, resource, DTO and controller</summary>

The connection and the resource:

```php
#[Connection(baseUri: new Setting('courses.baseUri'), allowedHosts: ['api.courses.example'])]
#[Auth\Bearer(token: new Secret('courses.token', prefix: 'COURSES_'))]
#[Retry(maxRetries: 2)]
interface CourseApi {}

#[Resource('/courses')]
interface CoursesApi extends CourseApi
{
    /** @return list<CourseDto> */
    #[Get(unwrap: 'data')]
    #[Cache(ttl: 3600, tags: ['courses', 'courses_{category}'], staleOnError: 86400)]
    public function list(#[Query] string $category): array;

    #[Get('/{id}', unwrap: 'data')]
    #[Cache(ttl: 3600, tags: ['course_{id}'])]
    #[OnStatus(404, returns: null)]
    public function find(int $id): ?CourseDto;
}
```

The DTO:

```php
final readonly class CourseDto
{
    public function __construct(
        public int $id,
        public string $title,
        public ?\DateTimeImmutable $startsAt = null,
    ) {}
}
```

The consumer:

```php
final class CourseController extends ActionController
{
    public function __construct(private readonly CoursesApi $courses) {}

    public function listAction(string $category): ResponseInterface
    {
        try {
            $this->view->assign('courses', $this->courses->list($category));
        } catch (ApiException $exception) {
            $this->view->assign('unavailable', true);
        }

        return $this->htmlResponse();
    }
}
```

</details>
