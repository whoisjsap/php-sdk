<?php
declare(strict_types=1);

namespace WhoisJsonApi\Model;

final readonly class HistoryField
{
    public function __construct(
        public string $state,
        public mixed $value,
        public ?string $reason,
    ) {
    }
}
