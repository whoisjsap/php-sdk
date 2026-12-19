<?php
declare(strict_types=1);

namespace WhoisJsonApi;

use WhoisJsonApi\Exception\CancellationError;

final readonly class Cancellation
{
    /** @param \Closure(): bool $check */
    public function __construct(private \Closure $check)
    {
    }

    public function isRequested(): bool
    {
        return ($this->check)();
    }

    public function check(): void
    {
        if ($this->isRequested()) {
            throw new CancellationError('Request canceled.');
        }
    }
}
