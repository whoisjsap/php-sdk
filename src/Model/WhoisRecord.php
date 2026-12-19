<?php
declare(strict_types=1);

namespace WhoisJsonApi\Model;

final readonly class WhoisRecord
{
    /**
     * @param list<string> $wireFields
     */
    public function __construct(
        public WhoisDomain $domain,
        public ?WhoisContact $registrar,
        public ?WhoisContact $registrant,
        public ?WhoisContact $administrative,
        public ?WhoisContact $technical,
        public ?WhoisContact $billing,
        private array $wireFields,
    ) {
    }

    /** Check original JSON key presence, including explicit null. */
    public function has(string $wireKey): bool
    {
        return in_array($wireKey, $this->wireFields, true);
    }
}
