<?php
declare(strict_types=1);

namespace WhoisJsonApi\Model;

final readonly class DnsWarning
{
    public function __construct(
        public ?string $code,
        public ?string $message,
        public ?string $type,
    ) {
    }
}
