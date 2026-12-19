<?php
declare(strict_types=1);

namespace WhoisJsonApi\Model;

final readonly class WhoisItemError
{
    public function __construct(
        public string $domain,
        public true $error,
        public string $message,
        public string|int $code,
    ) {
    }
}
