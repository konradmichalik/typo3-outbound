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

use KonradMichalik\Outbound\Context\ExecutionContext;
use KonradMichalik\Outbound\Observer\{CacheOutcome, CallRecord};
use KonradMichalik\Ttt\Http\Requests;
use KonradMichalik\Typo3Outbound\AdminPanel\OutboundCalls;
use KonradMichalik\Typo3Outbound\Observer\CallCollector;
use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\View\ViewFactoryInterface;

/**
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
#[CoversClass(OutboundCalls::class)]
final class OutboundCallsTest extends TestCase
{
    #[Test]
    public function theCollectedCallsAreStoredAsPlainValuesInMilliseconds(): void
    {
        $collector = $this->collector(
            new CallRecord('pets.find', 'petstore', 'GET', 'https://petstore.test/pets/1', 200, 0.1234, 1, CacheOutcome::Miss, null),
            new CallRecord('pets.list', 'petstore', 'GET', 'https://petstore.test/pets?api_key=***', null, 0.5, 0, null, 'TransportFailed'),
        );

        $data = $this->module($collector)->getDataToStore(Requests::get('https://example.test/')->build(), new Response());

        self::assertSame(['calls' => [
            ['endpoint' => 'pets.find', 'connection' => 'petstore', 'method' => 'GET', 'url' => 'https://petstore.test/pets/1', 'status' => 200, 'duration' => 123.4, 'retries' => 1, 'cache' => 'miss', 'error' => null],
            ['endpoint' => 'pets.list', 'connection' => 'petstore', 'method' => 'GET', 'url' => 'https://petstore.test/pets?api_key=***', 'status' => null, 'duration' => 500.0, 'retries' => 0, 'cache' => null, 'error' => 'TransportFailed'],
        ]], $data->getArrayCopy());
    }

    #[Test]
    public function storingTheCallsEmptiesTheCollector(): void
    {
        $collector = $this->collector(new CallRecord('pets.find', 'petstore', 'GET', 'https://petstore.test/pets/1', 200, 0.1, 0, null, null));

        $this->module($collector)->getDataToStore(Requests::get('https://example.test/')->build(), new Response());

        self::assertSame([], $collector->flush());
    }

    private function collector(CallRecord ...$records): CallCollector
    {
        $execution = self::createStub(ExecutionContext::class);
        $execution->method('isWeb')->willReturn(true);
        $execution->method('isDevelopment')->willReturn(true);
        $collector = new CallCollector($execution);
        foreach ($records as $record) {
            $collector->observe($record);
        }

        return $collector;
    }

    private function module(CallCollector $collector): OutboundCalls
    {
        return new OutboundCalls(self::createStub(ViewFactoryInterface::class), $collector);
    }
}
