<?php
declare(strict_types=1);

namespace WhoisJsonApi\Internal\Decode;

use WhoisJsonApi\Model\WhoisRecord;
use WhoisJsonApi\Model\WhoisDomain;
use WhoisJsonApi\Model\WhoisContact;
use WhoisJsonApi\Model\WhoisBatch;
use WhoisJsonApi\Model\WhoisItemError;

/** @internal */
final class Whois
{
    public static function whoisRecord(\stdClass $row): WhoisRecord
    {
        Shape::requireKeys($row, 'domain');
        Shape::noErrors($row);
        return new WhoisRecord(
            self::whoisDomain($row->domain),
            self::contact($row->registrar ?? null),
            self::contact($row->registrant ?? null),
            self::contact($row->administrative ?? null),
            self::contact($row->technical ?? null),
            self::contact($row->billing ?? null),
            array_map(strval(...), array_keys((array)$row)),
        );
    }

    private static function whoisDomain(\stdClass $row): WhoisDomain
    {
        Shape::requireKeys($row, 'domain');
        Shape::expect(($row->domain ?? '') !== '');
        return new WhoisDomain(
            $row->domain,
            $row->id ?? null,
            $row->punycode ?? null,
            $row->name ?? null,
            $row->extension ?? null,
            $row->whois_server ?? null,
            isset($row->status) ? Shape::strings($row->status) : null,
            isset($row->name_servers) ? Shape::strings($row->name_servers) : null,
            $row->dnssec ?? null,
            $row->created_date ?? null,
            $row->updated_date ?? null,
            $row->expiration_date ?? null,
            $row->created_date_in_time ?? null,
            $row->updated_date_in_time ?? null,
            $row->expiration_date_in_time ?? null,
            array_map(strval(...), array_keys((array)$row)),
        );
    }

    private static function whoisContact(\stdClass $row): WhoisContact
    {
        return new WhoisContact(
            $row->id ?? null,
            $row->name ?? null,
            $row->organization ?? null,
            $row->street ?? null,
            $row->city ?? null,
            $row->province ?? null,
            $row->postal_code ?? null,
            $row->country ?? null,
            $row->phone ?? null,
            $row->phone_ext ?? null,
            $row->fax ?? null,
            $row->fax_ext ?? null,
            $row->email ?? null,
            $row->referral_url ?? null,
            array_map(strval(...), array_keys((array)$row)),
        );
    }

    public static function whoisBatch(\stdClass $row): WhoisBatch
    {
        Shape::requireKeys($row, 'domains');
        $items = [];
        foreach (Shape::items($row->domains) as $item) {
            Shape::expect($item instanceof \stdClass);
            $items[] = ($item->error ?? null) === true
                ? self::whoisItemError($item)
                : self::whoisRecord($item);
        }
        return new WhoisBatch(
            $items,
        );
    }

    private static function whoisItemError(\stdClass $row): WhoisItemError
    {
        Shape::requireKeys($row, 'domain', 'error', 'message', 'code');
        foreach (['registrar', 'registrant', 'administrative', 'technical', 'billing', 'errors', 'errorCode'] as $field) {
            Shape::expect(!property_exists($row, $field));
        }
        return new WhoisItemError(
            $row->domain,
            $row->error,
            $row->message,
            $row->code,
        );
    }

    private static function contact(mixed $value): ?WhoisContact
    {
        return $value === null || $value === [] ? null : self::whoisContact($value);
    }
}
