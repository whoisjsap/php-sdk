<?php
declare(strict_types=1);

namespace WhoisJsonApi\Internal;

use WhoisJsonApi\Exception\ValidationError;

/** @internal */
final class Input
{
    private const TYPES = ['A', 'AAAA', 'MX', 'NS', 'TXT', 'CNAME', 'SOA', 'CAA'];

    public static function segment(string $value, string $reserved): string
    {
        if (in_array($value, ['.', '..', $reserved], true)
            || !preg_match('/^[\pL\pN\p{Mn}\p{Pc}.-]+$/uD', $value)) {
            throw new ValidationError('Invalid or reserved domain segment.');
        }
        return rawurlencode($value);
    }

    /** @param array<mixed> $items */
    public static function joined(array $items, bool $dns = false): string
    {
        if (!$items || !array_is_list($items) || (!$dns && count($items) > 20)) {
            throw new ValidationError('Invalid list size or keys.');
        }
        $names = [];
        foreach ($items as $item) {
            if (!is_string($item) || !preg_match('/\S/u', $item) || str_contains($item, ',')) {
                throw new ValidationError('Expected a nonblank string without commas.');
            }
            if ($dns) {
                $item = strtoupper(trim($item));
                if (!in_array($item, self::TYPES, true) || in_array($item, $names, true)) {
                    throw new ValidationError('Duplicate or unsupported DNS type.');
                }
            }
            $names[] = $item;
        }
        return implode(',', $names);
    }

    public static function hostname(string $value): string
    {
        $flags = IDNA_NONTRANSITIONAL_TO_ASCII | IDNA_USE_STD3_RULES | IDNA_CHECK_BIDI | IDNA_CHECK_CONTEXTJ;
        $ascii = $value === '' ? false : idn_to_ascii($value, $flags, INTL_IDNA_VARIANT_UTS46);
        $host = $ascii === false ? '' : strtolower($ascii);
        if (str_ends_with($host, '.')) {
            $host = substr($host, 0, -1);
        }
        if (!str_contains($host, '.') || strlen($host) > 253 || filter_var($host, FILTER_VALIDATE_IP)) {
            throw new ValidationError('Expected a hostname without a URL, IP or port.');
        }
        foreach (explode('.', $host) as $label) {
            if (!preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/D', $label)) {
                throw new ValidationError('Invalid hostname label.');
            }
        }
        return $host;
    }

    /** @return array<string, string|int> */
    public static function history(?string $from, ?string $to, ?int $limit, ?string $cursor): array
    {
        if ($limit !== null && ($limit < 1 || $limit > 100)) {
            throw new ValidationError('History limit must be 1 to 100.');
        }
        if ($cursor !== null && ($cursor === '' || strlen($cursor) > 2048 || !preg_match('//u', $cursor))) {
            throw new ValidationError('Invalid history cursor.');
        }
        $start = $from === null ? null : self::timestamp($from);
        $end = $to === null ? null : self::timestamp($to);
        if ($start !== null && $end !== null && $start >= $end) {
            throw new ValidationError('History start must precede end.');
        }
        return array_filter(compact('from', 'to', 'limit', 'cursor'), static fn($v) => $v !== null);
    }

    private static function timestamp(string $text): \DateTimeImmutable
    {
        $pattern = '/^([1-9]\d{3})-(\d\d)-(\d\d)T(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d'
            . '(?:\.\d{1,3})?(?:Z|[+-](?:[01]\d|2[0-3]):[0-5]\d)$/D';
        if (!preg_match($pattern, $text, $parts) || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])) {
            throw new ValidationError('Expected a timestamp with seconds and timezone.');
        }
        $utc = (new \DateTimeImmutable($text))->setTimezone(new \DateTimeZone('UTC'));
        $year = (int)$utc->format('Y');
        if ($year < 1000 || $year > 9999) {
            throw new ValidationError('History timestamp outside supported range.');
        }
        return $utc;
    }
}
