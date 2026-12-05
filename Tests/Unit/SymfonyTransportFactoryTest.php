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

use KonradMichalik\Outbound\Transport\SymfonyTransport;
use KonradMichalik\Ttt\Attribute\WithGlobal;
use KonradMichalik\Typo3Outbound\Transport\SymfonyTransportFactory;
use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;

/**
 * SymfonyTransportFactoryTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
#[CoversClass(SymfonyTransportFactory::class)]
final class SymfonyTransportFactoryTest extends TestCase
{
    #[Test]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['proxy' => 'http://proxy.example:3128']])]
    public function aStringProxyIsUsedAsIs(): void
    {
        self::assertSame(['proxy' => 'http://proxy.example:3128'], self::options());
    }

    #[Test]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['proxy' => ['http' => 'http://plain.example:3128', 'https' => 'http://secure.example:3128']]])]
    public function theHttpsProxyIsPreferredOverTheHttpProxy(): void
    {
        self::assertSame(['proxy' => 'http://secure.example:3128'], self::options());
    }

    #[Test]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['proxy' => ['http' => 'http://plain.example:3128']]])]
    public function anHttpOnlyProxyIsUsed(): void
    {
        self::assertSame(['proxy' => 'http://plain.example:3128'], self::options());
    }

    #[Test]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['proxy' => ['https' => 'http://secure.example:3128', 'no' => ['localhost', '.internal.example']]]])]
    public function theNoListBecomesACommaSeparatedNoProxy(): void
    {
        self::assertSame(
            ['proxy' => 'http://secure.example:3128', 'no_proxy' => 'localhost,.internal.example'],
            self::options(),
        );
    }

    #[Test]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['proxy' => ['https' => 'http://secure.example:3128', 'no' => []]]])]
    public function anEmptyNoListLeavesTheNoProxyEnvironmentVariableInEffect(): void
    {
        self::assertSame(['proxy' => 'http://secure.example:3128'], self::options());
    }

    #[Test]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['proxy' => ['https' => '', 'http' => 'http://plain.example:3128']]])]
    public function anEmptyHttpsEntryMeansNoProxyForHttps(): void
    {
        self::assertSame([], self::options());
    }

    #[Test]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['proxy' => ['https' => 'http://secure.example:3128', 'no' => ['', 'localhost', '']]]])]
    public function emptyEntriesOfTheNoListAreDropped(): void
    {
        self::assertSame(['proxy' => 'http://secure.example:3128', 'no_proxy' => 'localhost'], self::options());
    }

    #[Test]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['proxy' => '']])]
    public function anEmptyProxyStringPassesNoOptions(): void
    {
        self::assertSame([], self::options());
    }

    #[Test]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['proxy' => null]])]
    public function withoutAProxySettingNoOptionsArePassed(): void
    {
        self::assertSame([], self::options());
    }

    #[Test]
    #[WithGlobal('TYPO3_CONF_VARS', [])]
    public function aMissingHttpConfigurationPassesNoOptions(): void
    {
        self::assertSame([], self::options());
    }

    #[Test]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['proxy' => 'http://proxy.example:3128']])]
    public function createAcceptsAProxyConfiguration(): void
    {
        $this->expectNotToPerformAssertions();

        SymfonyTransportFactory::create();
    }

    /**
     * @return array{proxy?: string, no_proxy?: string} what reaches the Symfony client
     */
    private static function options(): array
    {
        return SymfonyTransport::clientOptions(...SymfonyTransportFactory::arguments());
    }
}
