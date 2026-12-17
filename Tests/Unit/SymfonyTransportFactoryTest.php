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
use KonradMichalik\Ttt\Attribute\{WithEnvironment, WithGlobal};
use KonradMichalik\Typo3Outbound\Transport\SymfonyTransportFactory;
use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Stringable;
use TYPO3\CMS\Core\Log\LogManagerInterface;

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

        SymfonyTransportFactory::create(self::logManager(new SpyLogger()));
    }

    #[Test]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['verify' => '/etc/ssl/corp-ca.pem']])]
    public function aCaBundlePathBecomesTheCafile(): void
    {
        self::assertSame(['cafile' => '/etc/ssl/corp-ca.pem'], SymfonyTransportFactory::clientOptions());
    }

    #[Test]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['verify' => __DIR__]])]
    public function aCaDirectoryBecomesTheCapath(): void
    {
        self::assertSame(['capath' => __DIR__], SymfonyTransportFactory::clientOptions());
    }

    #[Test]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['verify' => '1']])]
    public function aBooleanStringIsNotACaPath(): void
    {
        self::assertSame([], SymfonyTransportFactory::clientOptions());
    }

    #[Test]
    #[WithEnvironment('Production')]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['verify' => '0']])]
    public function theStringZeroCountsAsVerifyFalse(): void
    {
        $logger = new SpyLogger();

        SymfonyTransportFactory::create(self::logManager($logger));

        self::assertCount(1, $logger->messages);
    }

    #[Test]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['verify' => true]])]
    public function verifyTrueKeepsTheDefaults(): void
    {
        self::assertSame([], SymfonyTransportFactory::clientOptions());
    }

    #[Test]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['verify' => false]])]
    public function verifyFalseIsNotTakenOver(): void
    {
        self::assertSame([], SymfonyTransportFactory::clientOptions());
    }

    #[Test]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['cert' => '/etc/ssl/client.pem']])]
    public function aCertificatePathBecomesTheLocalCert(): void
    {
        self::assertSame(['local_cert' => '/etc/ssl/client.pem'], SymfonyTransportFactory::clientOptions());
    }

    #[Test]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['cert' => ['/etc/ssl/client.pem', 's3cret']]])]
    public function aCertificateWithPasswordSetsTheLocalCertAndPassphrase(): void
    {
        self::assertSame(
            ['local_cert' => '/etc/ssl/client.pem', 'passphrase' => 's3cret'],
            SymfonyTransportFactory::clientOptions(),
        );
    }

    #[Test]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['cert' => '/etc/ssl/client.pem', 'ssl_key' => '/etc/ssl/client.key']])]
    public function theSslKeyBecomesTheLocalPk(): void
    {
        self::assertSame(
            ['local_cert' => '/etc/ssl/client.pem', 'local_pk' => '/etc/ssl/client.key'],
            SymfonyTransportFactory::clientOptions(),
        );
    }

    #[Test]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['cert' => ['/etc/ssl/client.pem', 'cert-pw'], 'ssl_key' => ['/etc/ssl/client.key', 'key-pw']]])]
    public function theKeyPasswordWinsOverTheCertificatePassword(): void
    {
        self::assertSame(
            ['local_cert' => '/etc/ssl/client.pem', 'local_pk' => '/etc/ssl/client.key', 'passphrase' => 'key-pw'],
            SymfonyTransportFactory::clientOptions(),
        );
    }

    #[Test]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['cert' => '', 'ssl_key' => [], 'verify' => '', 'headers' => ['User-Agent' => '']]])]
    public function emptyAndMalformedValuesAreIgnored(): void
    {
        self::assertSame([], SymfonyTransportFactory::clientOptions());
    }

    #[Test]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['headers' => ['User-Agent' => 'Acme/1.0', 'X-Other' => 'no']]])]
    public function onlyTheUserAgentHeaderIsTakenOver(): void
    {
        self::assertSame(['headers' => ['User-Agent' => 'Acme/1.0']], SymfonyTransportFactory::clientOptions());
    }

    #[Test]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['timeout' => 0, 'connect_timeout' => 5, 'allow_redirects' => true, 'handler' => 'x']])]
    public function timeoutsRedirectsAndHandlerAreNotTakenOver(): void
    {
        self::assertSame([], SymfonyTransportFactory::clientOptions());
    }

    #[Test]
    #[WithEnvironment('Production')]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['verify' => false, 'cert' => ['/etc/ssl/client.pem', 's3cret']]])]
    public function verifyFalseWarnsOutsideDevelopmentWithoutValues(): void
    {
        $logger = new SpyLogger();

        SymfonyTransportFactory::create(self::logManager($logger));

        self::assertCount(1, $logger->messages);
        self::assertStringContainsString('verify', $logger->messages[0]);
        self::assertStringNotContainsString('s3cret', $logger->messages[0]);
    }

    #[Test]
    #[WithEnvironment('Development')]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['verify' => false]])]
    public function verifyFalseDoesNotWarnInDevelopment(): void
    {
        $logger = new SpyLogger();

        SymfonyTransportFactory::create(self::logManager($logger));

        self::assertSame([], $logger->messages);
    }

    #[Test]
    #[WithEnvironment('Production')]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => []])]
    public function noVerifySettingDoesNotWarn(): void
    {
        $logger = new SpyLogger();

        SymfonyTransportFactory::create(self::logManager($logger));

        self::assertSame([], $logger->messages);
    }

    #[Test]
    #[WithEnvironment('Production')]
    #[WithGlobal('TYPO3_CONF_VARS', ['HTTP' => ['verify' => true]])]
    public function verifyTrueDoesNotWarn(): void
    {
        $logger = new SpyLogger();

        SymfonyTransportFactory::create(self::logManager($logger));

        self::assertSame([], $logger->messages);
    }

    private static function logManager(AbstractLogger $logger): LogManagerInterface
    {
        return new class($logger) implements LogManagerInterface {
            public function __construct(private readonly AbstractLogger $logger) {}

            public function getLogger(string $name = ''): AbstractLogger
            {
                return $this->logger;
            }
        };
    }

    /**
     * @return array{proxy?: string, no_proxy?: string} what reaches the Symfony client
     */
    private static function options(): array
    {
        return SymfonyTransport::clientOptions(...SymfonyTransportFactory::arguments());
    }
}

/**
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final class SpyLogger extends AbstractLogger
{
    /** @var list<string> */
    public array $messages = [];

    public function log(mixed $level, string|Stringable $message, array $context = []): void
    {
        $this->messages[] = (string) $message;
    }
}
