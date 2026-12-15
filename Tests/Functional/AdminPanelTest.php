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

namespace KonradMichalik\Typo3Outbound\Tests\Functional;

use KonradMichalik\Outbound\Observer\CallObserver;
use KonradMichalik\Typo3Outbound\AdminPanel\OutboundCalls;
use KonradMichalik\Typo3Outbound\Observer\CallCollector;
use PHPUnit\Framework\Attributes\{CoversNothing, Test};
use TYPO3\CMS\Adminpanel\ModuleApi\ModuleData;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * AdminPanelTest.
 *
 * Boots TYPO3 with EXT:adminpanel and checks that the submodule ends up in its
 * module list and the container can build it.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
#[CoversNothing]
final class AdminPanelTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['adminpanel'];

    protected array $testExtensionsToLoad = ['konradmichalik/typo3-outbound'];

    #[Test]
    public function theSubmoduleIsRegisteredNextToTheCoreDebugSubmodules(): void
    {
        /** @var array{EXTCONF: array{adminpanel: array{modules: array{debug: array{submodules: array<string, array{module: string}>}}}}} $confVars */
        $confVars = $GLOBALS['TYPO3_CONF_VARS'];
        $modules = $confVars['EXTCONF']['adminpanel']['modules'];

        self::assertSame(OutboundCalls::class, $modules['debug']['submodules']['outbound']['module']);
        self::assertArrayHasKey('log', $modules['debug']['submodules']);
    }

    #[Test]
    public function theContainerBuildsTheSubmodule(): void
    {
        $module = $this->get(OutboundCalls::class);

        self::assertSame('debug_outbound', $module->getIdentifier());
    }

    #[Test]
    public function theTableEscapesWhatTheApiAndItsErrorsContain(): void
    {
        $GLOBALS['BE_USER'] = new BackendUserAuthentication();
        $call = ['endpoint' => 'PetApi::find', 'connection' => 'petstore', 'method' => 'GET', 'url' => 'https://example.com/pet?q=<script>alert(1)</script>', 'status' => 500, 'duration' => 12.5, 'retries' => 2, 'cache' => 'miss', 'error' => '<b>boom</b>'];

        $html = $this->get(OutboundCalls::class)->getContent(new ModuleData(['calls' => [$call]]));

        self::assertStringContainsString('petstore: PetApi::find', $html);
        self::assertStringContainsString('12.5 ms', $html);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        self::assertStringContainsString('&lt;b&gt;boom&lt;/b&gt;', $html);
        self::assertStringNotContainsString('<script>', $html);
        self::assertStringNotContainsString('<b>boom', $html);
    }

    #[Test]
    public function withoutCallsThePanelSaysSo(): void
    {
        $GLOBALS['BE_USER'] = new BackendUserAuthentication();

        $html = $this->get(OutboundCalls::class)->getContent(new ModuleData(['calls' => []]));

        self::assertStringContainsString('No API calls in this request', $html);
        self::assertStringNotContainsString('<table', $html);
    }

    #[Test]
    public function theRuntimeReportsToTheCollectorTheSubmoduleReads(): void
    {
        self::assertSame($this->get(CallCollector::class), $this->get(CallObserver::class));
    }
}
