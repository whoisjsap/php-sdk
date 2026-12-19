<?php
declare(strict_types=1);

namespace WhoisJsonApi;

final readonly class ResponseMeta
{
    public function __construct(
        public int $statusCode,
        public ?int $rateLimitLimit = null,
        public ?int $rateLimitRemaining = null,
        public ?int $rateLimitReset = null,
        public ?string $retryAfter = null,
    ) {
    }

    /** @internal
     * @param array<string, string|list<string>> $headers
     */
    public static function parse(int $status, #[\SensitiveParameter] array $headers, bool $dns = false): self
    {
        $all = [];
        foreach ($headers as $key => $values) {
            foreach ((array) $values as $value) {
                $all[strtolower($key)][] = trim($value);
            }
        }
        $single = static fn(string $key): ?string =>
            count($all[$key] ?? []) === 1 ? $all[$key][0] : null;
        $number = static function (string $key) use ($single): ?int {
            $value = $single($key);
            if ($value === null || !preg_match('/^[0-9]+$/D', $value)) {
                return null;
            }
            $digits = ltrim($value, '0');
            return $digits === '' || (string)(int)$digits === $digits ? (int)$digits : null;
        };
        $remaining = 'x-rate-limit-remaining';
        if ($dns && $status >= 200 && $status < 300 && !isset($all[$remaining])) {
            $remaining = 'x-requests-remaining';
        }
        return new self($status, $number('x-rate-limit-limit'), $number($remaining),
            $number('x-rate-limit-reset'), $single('retry-after'));
    }
}
