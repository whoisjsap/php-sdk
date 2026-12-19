<?php
declare(strict_types=1);

namespace WhoisJsonApi\Internal;

use WhoisJsonApi\Exception\{ApiError, AuthenticationError, PermissionError, RateLimitError, ValidationError};
use WhoisJsonApi\ResponseMeta;

/** @internal */
final class Failure
{
    private const INPUT_CODES = [
        'DOMAIN_INVALID', 'DOMAIN_INVALID_INFO', 'DNS_INVALID_TYPES', 'DNS_INVALID_DOMAIN',
        'WHOIS_HISTORY_INVALID_QUERY', 'WHOIS_HISTORY_INVALID_DOMAIN', 'WHOIS_HISTORY_INVALID_CURSOR',
        'SSL_HOST_INVALID',
    ];

    public static function raise(
        ResponseMeta $meta,
        #[\SensitiveParameter] string $body,
        #[\SensitiveParameter] string $token,
    ): never {
        $json = json_decode($body);
        $message = $json->message ?? $json->error ?? null;
        $code = $json->code ?? null;
        $type = match ($meta->statusCode) {
            401 => AuthenticationError::class,
            403 => PermissionError::class,
            429 => RateLimitError::class,
            400 => in_array($code, self::INPUT_CODES, true) ? ValidationError::class : ApiError::class,
            default => ApiError::class,
        };
        throw new $type(
            'API request failed (HTTP ' . $meta->statusCode . ').',
            $meta,
            $body,
            is_string($message) ? str_replace($token, '[redacted]', $message) : null,
            is_string($code) ? str_replace($token, '[redacted]', $code) : (is_int($code) || is_float($code) ? $code : null),
        );
    }
}
