<?php
declare(strict_types=1);

namespace WhoisJsonApi\Model;

final readonly class WhoisContact
{
    /**
     * @param list<string> $wireFields
     */
    public function __construct(
        public ?string $id,
        public ?string $name,
        public ?string $organization,
        public ?string $street,
        public ?string $city,
        public ?string $province,
        public ?string $postalCode,
        public ?string $country,
        public ?string $phone,
        public ?string $phoneExt,
        public ?string $fax,
        public ?string $faxExt,
        public ?string $email,
        public ?string $referralUrl,
        private array $wireFields,
    ) {
    }

    /** Check original JSON key presence, including explicit null. */
    public function has(string $wireKey): bool
    {
        return in_array($wireKey, $this->wireFields, true);
    }
}
