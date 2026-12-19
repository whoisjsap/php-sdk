<?php
declare(strict_types=1);

namespace WhoisJsonApi\Model;

final readonly class SslCertificateLookup
{
    /**
     * @param list<string> $issues
     */
    public function __construct(
        public string $hostname,
        public int $port,
        public string $checkedAt,
        public string $status,
        public array $issues,
        public Certificate $certificate,
    ) {
    }
}
