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
use KonradMichalik\Outbound\Observer\CallRecord;
use KonradMichalik\Typo3Outbound\Observer\CallCollector;
use PHPUnit\Framework\Attributes\{CoversClass, Test, TestWith};
use PHPUnit\Framework\TestCase;

/**
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
#[CoversClass(CallCollector::class)]
final class CallCollectorTest extends TestCase
{
    #[Test]
    public function aWebRequestInDevelopmentKeepsEveryRecordInOrder(): void
    {
        $collector = new CallCollector($this->execution(web: true, development: true));
        $first = $this->record('pets.find');
        $second = $this->record('pets.list');

        $collector->observe($first);
        $collector->observe($second);

        self::assertSame([$first, $second], $collector->flush());
    }

    #[Test]
    #[TestWith([true, false], 'production on the web')]
    #[TestWith([false, true], 'development on the command line')]
    public function nothingIsKeptOutsideAWebRequestInDevelopment(bool $web, bool $development): void
    {
        $collector = new CallCollector($this->execution($web, $development));

        $collector->observe($this->record('pets.find'));

        self::assertSame([], $collector->flush());
    }

    #[Test]
    public function flushingEmptiesTheCollector(): void
    {
        $collector = new CallCollector($this->execution(web: true, development: true));
        $collector->observe($this->record('pets.find'));

        $collector->flush();

        self::assertSame([], $collector->flush());
    }

    private function execution(bool $web, bool $development): ExecutionContext
    {
        $execution = self::createStub(ExecutionContext::class);
        $execution->method('isWeb')->willReturn($web);
        $execution->method('isDevelopment')->willReturn($development);

        return $execution;
    }

    private function record(string $endpoint): CallRecord
    {
        return new CallRecord($endpoint, 'petstore', 'GET', 'https://petstore.test/pets', 200, 0.1, 0, null, null);
    }
}
