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

namespace KonradMichalik\Typo3Outbound\AdminPanel;

use KonradMichalik\Outbound\Observer\CallRecord;
use KonradMichalik\Typo3Outbound\Observer\CallCollector;
use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use TYPO3\CMS\Adminpanel\ModuleApi\{AbstractSubModule, DataProviderInterface, ModuleData};
use TYPO3\CMS\Core\View\{ViewFactoryData, ViewFactoryInterface};

use function array_map;
use function round;

/**
 * OutboundCalls.
 *
 * Admin Panel submodule of "Debug" that lists the API calls of the request.
 * Registered only when EXT:adminpanel is installed.
 *
 * @internal
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final class OutboundCalls extends AbstractSubModule implements DataProviderInterface
{
    public function __construct(
        private readonly ViewFactoryInterface $viewFactory,
        private readonly CallCollector $collector,
    ) {}

    public function getIdentifier(): string
    {
        return 'debug_outbound';
    }

    public function getLabel(): string
    {
        return $this->getLanguageService()->sL('LLL:EXT:typo3_outbound/Resources/Private/Language/locallang.xlf:adminpanel.label');
    }

    // TYPO3 13 passes only the request.
    public function getDataToStore(ServerRequestInterface $request, ?ResponseInterface $response = null): ModuleData
    {
        return new ModuleData(['calls' => array_map(self::toArray(...), $this->collector->flush())]);
    }

    public function getContent(ModuleData $data): string
    {
        $view = $this->viewFactory->create(new ViewFactoryData(
            templateRootPaths: ['EXT:typo3_outbound/Resources/Private/Templates'],
        ));
        $view->assignMultiple([
            'calls' => $data['calls'] ?? [],
            'languageKey' => $this->getBackendUser()->user['lang'] ?? null,
        ]);

        return $view->render('AdminPanel/OutboundCalls');
    }

    /**
     * @return array{endpoint: string, connection: string, method: string, url: string, status: ?int, duration: float, retries: int, cache: ?string, error: ?string}
     */
    private static function toArray(CallRecord $record): array
    {
        return [
            'endpoint' => $record->endpoint,
            'connection' => $record->connection,
            'method' => $record->method,
            'url' => $record->url,
            'status' => $record->status,
            'duration' => round($record->duration * 1000, 1),
            'retries' => $record->retries,
            'cache' => $record->cache?->value,
            'error' => $record->error,
        ];
    }
}
