<?php
declare(strict_types=1);

namespace WhoisJsonApi\Model;

final readonly class HistoryPagination
{
    public function __construct(
        public int $limit,
        public bool $hasMore,
        public ?string $nextCursor,
    ) {
    }
}
