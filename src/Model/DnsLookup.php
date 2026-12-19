<?php
declare(strict_types=1);

namespace WhoisJsonApi\Model;

final readonly class DnsLookup
{
    /**
     * @param list<string> $requestedTypes
     * @param array<string,list<DnsRecord>> $records
     * @param list<DnsWarning> $warnings
     */
    public function __construct(
        public string $domain,
        public string $domainAscii,
        public string $status,
        public string $resolverPolicy,
        public array $requestedTypes,
        public ?string $fetchedAt,
        public ?string $expiresAt,
        public array $records,
        public array $warnings,
    ) {
    }
}
