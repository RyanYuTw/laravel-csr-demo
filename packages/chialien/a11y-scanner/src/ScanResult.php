<?php

namespace ChiaLien\A11yScanner;

final readonly class ScanResult
{
    /** @param list<array{rule: string, message: string, severity: string}> $issues */
    public function __construct(
        public int $score,
        public array $issues,
    ) {}

    public function toArray(): array
    {
        return [
            'score' => $this->score,
            'issues' => $this->issues,
        ];
    }
}
