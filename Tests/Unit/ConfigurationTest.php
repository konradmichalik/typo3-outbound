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

use KonradMichalik\Ttt\Attribute\{WithGlobal, WithTypo3ConfVars};
use KonradMichalik\Typo3Outbound\AdminPanel\OutboundCalls;
use KonradMichalik\Typo3Outbound\Configuration\Configuration;
use PHPUnit\Framework\Attributes\{CoversClass, DataProvider, Test};
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Cache\Backend\{SimpleFileBackend, Typo3DatabaseBackend};
use TYPO3\CMS\Core\Cache\Frontend\{PhpFrontend, VariableFrontend};

/**
 * ConfigurationTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
#[CoversClass(Configuration::class)]
#[WithGlobal('TYPO3_CONF_VARS', [])]
final class ConfigurationTest extends TestCase
{
    #[Test]
    public function allThreeCachesAreRegisteredWithTheirBackendAndGroups(): void
    {
        Configuration::registerCaches();

        self::assertSame([
            'outbound' => ['frontend' => VariableFrontend::class, 'backend' => Typo3DatabaseBackend::class, 'groups' => ['pages', 'all']],
            'outbound_state' => ['frontend' => VariableFrontend::class, 'backend' => Typo3DatabaseBackend::class, 'groups' => ['system']],
            'outbound_proxies' => ['frontend' => PhpFrontend::class, 'backend' => SimpleFileBackend::class, 'groups' => ['system']],
        ], $this->registeredCaches());
    }

    #[Test]
    #[DataProvider('cacheIdentifiers')]
    public function aCacheConfiguredByTheProjectIsNotOverwritten(string $identifier, WithTypo3ConfVars $projectConfiguration): void
    {
        Configuration::registerCaches();

        self::assertSame(['backend' => 'ProjectBackend'], $this->registeredCaches()[$identifier]);
    }

    #[Test]
    public function theAdminPanelSubmoduleIsRegisteredBelowDebug(): void
    {
        Configuration::registerAdminPanelModule();

        self::assertSame(['module' => OutboundCalls::class], $this->adminPanelModules()['debug']['submodules']['outbound']);
    }

    #[Test]
    #[WithTypo3ConfVars(['EXTCONF' => ['adminpanel' => ['modules' => ['debug' => ['submodules' => ['outbound' => ['module' => 'ProjectModule']]]]]]])]
    public function anAdminPanelSubmoduleConfiguredByTheProjectIsNotOverwritten(): void
    {
        Configuration::registerAdminPanelModule();

        self::assertSame(['module' => 'ProjectModule'], $this->adminPanelModules()['debug']['submodules']['outbound']);
    }

    /**
     * @return iterable<string, array{string, WithTypo3ConfVars}>
     */
    public static function cacheIdentifiers(): iterable
    {
        foreach (['outbound', 'outbound_state', 'outbound_proxies'] as $identifier) {
            yield $identifier => [$identifier, new WithTypo3ConfVars(['SYS' => ['caching' => ['cacheConfigurations' => [$identifier => ['backend' => 'ProjectBackend']]]]])];
        }
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function registeredCaches(): array
    {
        /** @var array{SYS: array{caching: array{cacheConfigurations: array<string, array<string, mixed>>}}} $confVars */
        $confVars = $GLOBALS['TYPO3_CONF_VARS'];

        return $confVars['SYS']['caching']['cacheConfigurations'];
    }

    /**
     * @return array{debug: array{submodules: array<string, array<string, string>>}}
     */
    private function adminPanelModules(): array
    {
        /** @var array{EXTCONF: array{adminpanel: array{modules: array{debug: array{submodules: array<string, array<string, string>>}}}}} $confVars */
        $confVars = $GLOBALS['TYPO3_CONF_VARS'];

        return $confVars['EXTCONF']['adminpanel']['modules'];
    }
}
