<?php
declare(strict_types=1);

namespace WhoisJsonApi\Model;

final readonly class HistoryComparison
{
    public function __construct(
        public string $state,
        public string $message,
    ) {
    }
}
