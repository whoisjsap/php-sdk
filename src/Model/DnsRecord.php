<?php
declare(strict_types=1);

namespace WhoisJsonApi\Model;

final readonly class DnsRecord
{
    public function __construct(
        public string|int|float|bool|null $name,
        public string|int|float|bool|null $type,
        public string|int|float|bool|null $class,
        public string|int|float|bool|null $ttl,
        public string|int|float|bool|null $value,
        public string|int|float|bool|null $priority,
        public string|int|float|bool|null $exchange,
        public string|int|float|bool|null $target,
        public string|int|float|bool|null $mname,
        public string|int|float|bool|null $rname,
        public string|int|float|bool|null $serial,
        public string|int|float|bool|null $refresh,
        public string|int|float|bool|null $retry,
        public string|int|float|bool|null $expire,
        public string|int|float|bool|null $minimum,
        public string|int|float|bool|null $flags,
        public string|int|float|bool|null $tag,
    ) {
    }
}
