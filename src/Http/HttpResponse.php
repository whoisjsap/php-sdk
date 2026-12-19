<?php
declare(strict_types=1);

namespace WhoisJsonApi\Http;

final readonly class HttpResponse
{
    /** @param array<string, string|list<string>> $headers */
    public function __construct(
        public int $status,
        #[\SensitiveParameter] public array $headers,
        #[\SensitiveParameter] public string $body,
    ) {
    }
}
