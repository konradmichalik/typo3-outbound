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

use KonradMichalik\Outbound\Command\{GenerateCommand, SpecCheckCommand};
use PHPUnit\Framework\Attributes\{CoversNothing, Test};
use TYPO3\CMS\Core\Console\CommandRegistry;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * CommandsTest.
 *
 * Both OpenAPI commands are registered whether or not sebastian/diff is installed:
 * only `outbound:spec:generate --diff` needs it, and the core answers without the
 * package with exit code 2 and the hint to require it.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
#[CoversNothing]
final class CommandsTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = ['konradmichalik/typo3-outbound'];

    #[Test]
    public function theOpenApiCommandsAreRegisteredUnderTheirCurrentNames(): void
    {
        $registry = $this->get(CommandRegistry::class);

        self::assertInstanceOf(GenerateCommand::class, $registry->getCommandByIdentifier('outbound:spec:generate'));
        self::assertInstanceOf(SpecCheckCommand::class, $registry->getCommandByIdentifier('outbound:spec:check'));
    }

    #[Test]
    public function theCommandOfTheOldNameIsGone(): void
    {
        self::assertFalse($this->get(CommandRegistry::class)->has('outbound:generate'));
    }
}
