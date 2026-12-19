<?php
declare(strict_types=1);

namespace WhoisJsonApi\Model;

final readonly class Certificate
{
    /**
     * @param list<string> $dnsNames
     */
    public function __construct(
        public string $subjectCommonName,
        public CertificateIssuer $issuer,
        public array $dnsNames,
        public string $validFrom,
        public string $expiresAt,
        public int $daysRemaining,
        public string $serialNumber,
        public string $fingerprintSha256,
    ) {
    }
}
