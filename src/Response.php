<?php
declare(strict_types=1);

namespace WhoisJsonApi;

/** @template T of object */
final readonly class Response implements \JsonSerializable
{
    /** @param T $data */
    public function __construct(
        public object $data,
        public ResponseMeta $meta,
        #[\SensitiveParameter] public string $raw,
    ) {
    }

    /** @return array{meta: ResponseMeta} */
    public function __debugInfo(): array
    {
        return ['meta' => $this->meta];
    }

    /** @return array{meta: ResponseMeta} */
    public function jsonSerialize(): array
    {
        return $this->__debugInfo();
    }
}
