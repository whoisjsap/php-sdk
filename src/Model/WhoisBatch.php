<?php
declare(strict_types=1);

namespace WhoisJsonApi\Model;

final readonly class WhoisBatch
{
    /**
     * @param list<WhoisRecord|WhoisItemError> $domains
     */
    public function __construct(
        public array $domains,
    ) {
    }
}
