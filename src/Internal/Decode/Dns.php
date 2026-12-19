<?php
declare(strict_types=1);

namespace WhoisJsonApi\Internal\Decode;

use WhoisJsonApi\Model\DnsLookup;
use WhoisJsonApi\Model\DnsRecord;
use WhoisJsonApi\Model\DnsWarning;
use WhoisJsonApi\Model\DomainStatus;

/** @internal */
final class Dns
{
    public static function dnsLookup(\stdClass $row): DnsLookup
    {
        Shape::requireKeys($row, 'domain', 'domain_ascii', 'status', 'resolver_policy', 'requested_types', 'fetched_at', 'expires_at', 'records', 'warnings');
        Shape::expect($row->records instanceof \stdClass && $row->status !== '');
        $groups = [];
        foreach (get_object_vars($row->records) as $type => $records) {
            $groups[$type] = array_map(self::dnsRecord(...), Shape::items($records));
        }
        foreach (Shape::strings($row->requested_types) as $type) {
            Shape::expect(isset($groups[$type]));
        }
        return new DnsLookup(
            $row->domain,
            $row->domain_ascii,
            $row->status,
            $row->resolver_policy,
            Shape::strings($row->requested_types),
            $row->fetched_at,
            $row->expires_at,
            $groups,
            array_map(self::dnsWarning(...), Shape::items($row->warnings)),
        );
    }

    private static function dnsRecord(\stdClass $row): DnsRecord
    {
        return new DnsRecord(
            $row->name ?? null,
            $row->type ?? null,
            $row->class ?? null,
            $row->ttl ?? null,
            $row->value ?? null,
            $row->priority ?? null,
            $row->exchange ?? null,
            $row->target ?? null,
            $row->mname ?? null,
            $row->rname ?? null,
            $row->serial ?? null,
            $row->refresh ?? null,
            $row->retry ?? null,
            $row->expire ?? null,
            $row->minimum ?? null,
            $row->flags ?? null,
            $row->tag ?? null,
        );
    }

    private static function dnsWarning(\stdClass $row): DnsWarning
    {
        return new DnsWarning(
            $row->code ?? null,
            $row->message ?? null,
            $row->type ?? null,
        );
    }

    public static function domainStatus(\stdClass $row): DomainStatus
    {
        Shape::requireKeys($row, 'domain', 'status');
        Shape::expect(in_array($row->status ?? null, ['active', 'inactive'], true));
        return new DomainStatus(
            $row->domain,
            $row->status,
        );
    }
}
