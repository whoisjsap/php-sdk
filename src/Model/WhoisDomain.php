<?php
declare(strict_types=1);

namespace WhoisJsonApi\Model;

final readonly class WhoisDomain
{
    /**
     * @param list<string>|null $status
     * @param list<string>|null $nameServers
     * @param list<string> $wireFields
     */
    public function __construct(
        public string $domain,
        public ?string $id,
        public ?string $punycode,
        public ?string $name,
        public ?string $extension,
        public ?string $whoisServer,
        public ?array $status,
        public ?array $nameServers,
        public ?bool $dnssec,
        public ?string $createdDate,
        public ?string $updatedDate,
        public ?string $expirationDate,
        public ?string $createdDateInTime,
        public ?string $updatedDateInTime,
        public ?string $expirationDateInTime,
        private array $wireFields,
    ) {
    }

    /** Check original JSON key presence, including explicit null. */
    public function has(string $wireKey): bool
    {
        return in_array($wireKey, $this->wireFields, true);
    }
}
