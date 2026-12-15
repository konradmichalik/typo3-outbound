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

namespace KonradMichalik\Typo3Outbound\Observer;

use KonradMichalik\Outbound\Context\ExecutionContext;
use KonradMichalik\Outbound\Observer\{CallObserver, CallRecord};

/**
 * CallCollector.
 *
 * Keeps the calls of the current web request for the Admin Panel. Records are
 * kept in the Development context only, so production and long running
 * commands never accumulate them.
 *
 * @internal
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final class CallCollector implements CallObserver
{
    /** @var list<CallRecord> */
    private array $records = [];

    public function __construct(
        private readonly ExecutionContext $execution,
    ) {}

    public function observe(CallRecord $record): void
    {
        if ($this->execution->isWeb() && $this->execution->isDevelopment()) {
            $this->records[] = $record;
        }
    }

    /**
     * @return list<CallRecord>
     */
    public function flush(): array
    {
        $records = $this->records;
        $this->records = [];

        return $records;
    }
}
