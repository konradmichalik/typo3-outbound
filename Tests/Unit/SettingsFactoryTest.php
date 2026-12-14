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

use KonradMichalik\Outbound\Runtime\Settings;
use KonradMichalik\Ttt\Attribute\{WithExtensionConfiguration, WithTypo3ConfVars};
use KonradMichalik\Typo3Outbound\Configuration\SettingsFactory;
use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;

/**
 * SettingsFactoryTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
#[CoversClass(SettingsFactory::class)]
final class SettingsFactoryTest extends TestCase
{
    #[Test]
    #[WithExtensionConfiguration('typo3_outbound', ['webTimeout' => '1.5', 'maxResponseBytes' => '1024'])]
    public function extensionConfigurationValuesBecomeSettings(): void
    {
        $settings = (new SettingsFactory(new ExtensionConfiguration()))->create();

        self::assertSame(1.5, $settings->webTimeout);
        self::assertSame(1024, $settings->maxResponseBytes);
        self::assertSame((new Settings())->cliTimeout, $settings->cliTimeout);
    }

    #[Test]
    public function aMissingExtensionConfigurationFallsBackToDefaults(): void
    {
        self::assertEquals(new Settings(), (new SettingsFactory(new ExtensionConfiguration()))->create());
    }

    #[Test]
    #[WithTypo3ConfVars(['EXTENSIONS' => ['typo3_outbound' => 'unexpected']])]
    public function aNonArrayConfigurationFallsBackToDefaults(): void
    {
        self::assertEquals(new Settings(), (new SettingsFactory(new ExtensionConfiguration()))->create());
    }
}
