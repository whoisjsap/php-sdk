<?php
declare(strict_types=1);

namespace WhoisJsonApi\Model;

final readonly class HistoryPage
{
    /**
     * @param list<HistoryEvent> $events
     */
    public function __construct(
        public string $domain,
        public string $historyStatus,
        public string $pageStatus,
        public array $events,
        public ?HistoryObservation $observation,
        public HistoryCoverage $coverage,
        public HistoryPagination $pagination,
    ) {
    }
}
