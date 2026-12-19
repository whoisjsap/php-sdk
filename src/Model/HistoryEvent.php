<?php
declare(strict_types=1);

namespace WhoisJsonApi\Model;

final readonly class HistoryEvent
{
    /**
     * @param list<HistoryChange> $changes
     */
    public function __construct(
        public string $source,
        public string $previousSource,
        public string $observedAt,
        public string $previousObservedAt,
        public array $changes,
    ) {
    }
}
