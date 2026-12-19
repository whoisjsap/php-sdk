<?php
declare(strict_types=1);

namespace WhoisJsonApi\Http;

final readonly class Request
{
    public function __construct(
        public string $url,
        #[\SensitiveParameter] private string $token,
        public int $timeoutMs,
    ) {
    }

    public function authorization(): string
    {
        return 'Bearer ' . $this->token;
    }

    /** @return array<string, int> */
    public function __debugInfo(): array
    {
        return ['timeoutMs' => $this->timeoutMs];
    }

    public function __serialize(): never
    {
        throw new \LogicException('Requests cannot be serialized.');
    }
}
