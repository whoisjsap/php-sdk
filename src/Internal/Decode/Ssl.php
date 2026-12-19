<?php
declare(strict_types=1);

namespace WhoisJsonApi\Internal\Decode;

use WhoisJsonApi\Model\SslCertificateLookup;
use WhoisJsonApi\Model\Certificate;
use WhoisJsonApi\Model\CertificateIssuer;

/** @internal */
final class Ssl
{
    public static function sslCertificateLookup(\stdClass $row): SslCertificateLookup
    {
        Shape::requireKeys($row, 'hostname', 'port', 'checked_at', 'status', 'issues', 'certificate');
        Shape::expect(in_array($row->status ?? null, ['valid', 'invalid'], true));
        return new SslCertificateLookup(
            $row->hostname,
            $row->port,
            $row->checked_at,
            $row->status,
            Shape::strings($row->issues),
            self::certificate($row->certificate),
        );
    }

    private static function certificate(\stdClass $row): Certificate
    {
        Shape::requireKeys($row, 'subject_common_name', 'issuer', 'dns_names', 'valid_from', 'expires_at', 'days_remaining', 'serial_number', 'fingerprint_sha256');
        return new Certificate(
            $row->subject_common_name,
            self::certificateIssuer($row->issuer),
            Shape::strings($row->dns_names),
            $row->valid_from,
            $row->expires_at,
            $row->days_remaining,
            $row->serial_number,
            $row->fingerprint_sha256,
        );
    }

    private static function certificateIssuer(\stdClass $row): CertificateIssuer
    {
        Shape::requireKeys($row, 'country', 'organization', 'common_name');
        return new CertificateIssuer(
            $row->country,
            $row->organization,
            $row->common_name,
        );
    }
}
