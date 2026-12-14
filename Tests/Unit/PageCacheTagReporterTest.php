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

namespace KonradMichalik\Typo3Outbound\Tests\Unit;

use KonradMichalik\Ttt\Attribute\WithGlobal;
use KonradMichalik\Ttt\Http\Requests;
use KonradMichalik\Ttt\Reflection\ObjectBuilder;
use KonradMichalik\Typo3Outbound\Cache\PageCacheTagReporter;
use KonradMichalik\Typo3Outbound\Context\RequestContext;
use PHPUnit\Framework\Attributes\{CoversClass, DataProvider, Test};
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Cache\{CacheDataCollector, CacheTag};
use TYPO3\CMS\Core\Site\SiteFinder;

/**
 * PageCacheTagReporterTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
#[CoversClass(PageCacheTagReporter::class)]
#[WithGlobal('TYPO3_REQUEST', null)]
final class PageCacheTagReporterTest extends TestCase
{
    #[Test]
    public function tagsAndLifetimeReachTheFrontendCacheCollector(): void
    {
        $collector = new CacheDataCollector();
        $context = new RequestContext(ObjectBuilder::withoutConstructor(SiteFinder::class)->build());
        $context->setRequest(Requests::get('https://localhost/')->withAttribute('frontend.cache.collector', $collector)->build());

        (new PageCacheTagReporter($context))->report(['outbound_petstore', 'petstore_pet_10'], 60);

        self::assertEquals([new CacheTag('outbound_petstore', 60), new CacheTag('petstore_pet_10', 60)], array_values($collector->getCacheTags()));
        self::assertLessThanOrEqual(60, $collector->resolveLifetime());
    }

    #[Test]
    #[DataProvider('globalRequestWithCollector')]
    public function aCollectorAddedLaterIsFoundThroughTheGlobalRequest(CacheDataCollector $collector, WithGlobal $globalRequest): void
    {
        $context = new RequestContext(ObjectBuilder::withoutConstructor(SiteFinder::class)->build());
        $context->setRequest(Requests::get('https://localhost/')->build());

        (new PageCacheTagReporter($context))->report(['outbound_petstore'], 30);

        self::assertCount(1, $collector->getCacheTags());
    }

    #[Test]
    #[DataProvider('globalRequestWithoutCollector')]
    public function aGlobalRequestWithoutCollectorFallsBackToTheContextRequest(WithGlobal $globalRequest): void
    {
        $collector = new CacheDataCollector();
        $context = new RequestContext(ObjectBuilder::withoutConstructor(SiteFinder::class)->build());
        $context->setRequest(Requests::get('https://localhost/')->withAttribute('frontend.cache.collector', $collector)->build());

        (new PageCacheTagReporter($context))->report(['outbound_petstore'], 30);

        self::assertCount(1, $collector->getCacheTags());
    }

    #[Test]
    public function anAttributeThatIsNoCollectorIsIgnored(): void
    {
        $context = new RequestContext(ObjectBuilder::withoutConstructor(SiteFinder::class)->build());
        $context->setRequest(Requests::get('https://localhost/')->withAttribute('frontend.cache.collector', 'not-a-collector')->build());
        $this->expectNotToPerformAssertions();

        (new PageCacheTagReporter($context))->report(['outbound_petstore'], 60);
    }

    /**
     * @return iterable<string, array{WithGlobal}>
     */
    public static function globalRequestWithoutCollector(): iterable
    {
        yield 'global request without collector' => [new WithGlobal('TYPO3_REQUEST', Requests::get('https://localhost/')->build())];
    }

    /**
     * Attribute arguments cannot call the request builder, so the request is built here.
     *
     * @return iterable<string, array{CacheDataCollector, WithGlobal}>
     */
    public static function globalRequestWithCollector(): iterable
    {
        $collector = new CacheDataCollector();

        yield 'collector on the global request' => [$collector, new WithGlobal('TYPO3_REQUEST', Requests::get('https://localhost/')->withAttribute('frontend.cache.collector', $collector)->build())];
    }
}
