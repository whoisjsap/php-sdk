<?php
declare(strict_types=1);

namespace WhoisJsonApi\Model;

final readonly class CertificateIssuer
{
    public function __construct(
        public string $country,
        public string $organization,
        public string $commonName,
    ) {
    }
}
