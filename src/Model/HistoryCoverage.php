<?php
declare(strict_types=1);

namespace WhoisJsonApi\Model;

final readonly class HistoryCoverage
{
    public function __construct(
        public string $scope,
        public int $observationCount,
        public int $unreadableObservationCount,
        public ?string $firstObservedAt,
        public ?string $lastObservedAt,
        public ?string $archiveCheckedAt,
        public ?string $emptyValidUntil,
    ) {
    }
}
