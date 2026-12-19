<?php
declare(strict_types=1);

namespace WhoisJsonApi\Model;

final readonly class HistoryObservation
{
    /**
     * @param array<string,HistoryField> $values
     */
    public function __construct(
        public string $source,
        public string $observedAt,
        public string $lastCheckedAt,
        public array $values,
        public HistoryComparison $comparison,
    ) {
    }
}
