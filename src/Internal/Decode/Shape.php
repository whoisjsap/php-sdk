<?php
declare(strict_types=1);

namespace WhoisJsonApi\Internal\Decode;

/** @internal */
final class Shape
{
    /** @phpstan-assert true $condition */
    public static function expect(bool $condition): void
    {
        if (!$condition) {
            throw new \UnexpectedValueException('Invalid response shape.');
        }
    }

    public static function requireKeys(\stdClass $row, string ...$keys): void
    {
        foreach ($keys as $key) {
            self::expect(property_exists($row, $key));
        }
    }

    public static function noErrors(\stdClass $row): void
    {
        foreach (get_object_vars($row) as $key => $_) {
            self::expect(!in_array(strtolower((string)$key), ['error', 'errors', 'errorcode'], true));
        }
    }

    /** @return list<mixed> */
    public static function items(mixed $items): array
    {
        if (!is_array($items) || !array_is_list($items)) {
            throw new \UnexpectedValueException('Expected list.');
        }
        return $items;
    }

    /** @return list<string> */
    public static function strings(mixed $items): array
    {
        $values = [];
        foreach (self::items($items) as $item) {
            self::expect(is_string($item));
            $values[] = $item;
        }
        return $values;
    }
}
