<?php
declare(strict_types=1);

namespace WhoisJsonApi\Model;

final readonly class HistoryChange
{
    public function __construct(
        public string $path,
        public HistoryField $before,
        public HistoryField $after,
    ) {
    }
}
