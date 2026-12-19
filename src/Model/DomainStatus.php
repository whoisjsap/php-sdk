<?php
declare(strict_types=1);

namespace WhoisJsonApi\Model;

final readonly class DomainStatus
{
    public function __construct(
        public string $domain,
        public string $status,
    ) {
    }
}
