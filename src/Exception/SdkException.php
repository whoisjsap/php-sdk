<?php
declare(strict_types=1);

namespace WhoisJsonApi\Exception;

use WhoisJsonApi\ResponseMeta;

abstract class SdkException extends \RuntimeException implements \JsonSerializable
{
    public function __construct(
        string $summary,
        public readonly ?ResponseMeta $meta = null,
        #[\SensitiveParameter] public readonly ?string $raw = null,
        #[\SensitiveParameter] public readonly ?string $serviceMessage = null,
        #[\SensitiveParameter] public readonly int|float|string|null $serviceCode = null,
    ) {
        parent::__construct($summary);
    }

    /** @return array<string, mixed> */
    public function __debugInfo(): array
    {
        return ['error' => static::class, 'statusCode' => $this->meta?->statusCode];
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return $this->__debugInfo();
    }
}
