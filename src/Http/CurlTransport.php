<?php
declare(strict_types=1);

namespace WhoisJsonApi\Http;

use WhoisJsonApi\Cancellation;
use WhoisJsonApi\Exception\CancellationError;
use WhoisJsonApi\Exception\NetworkError;
use WhoisJsonApi\Exception\TimeoutError;
use WhoisJsonApi\ResponseMeta;

final class CurlTransport implements Transport
{
    /** @internal Test seam for exercising callbacks without opening a socket.
     * @param null|\Closure(array<int, mixed>): int $execute
     */
    public function __construct(private readonly ?\Closure $execute = null)
    {
    }

    public function send(#[\SensitiveParameter] Request $request, ?Cancellation $cancellation): HttpResponse
    {
        $status = null;
        $headers = [];
        $body = '';
        $abort = null;
        $canceled = false;
        $options = [
            CURLOPT_URL => $request->url,
            CURLOPT_HTTPGET => true,
            CURLOPT_HTTPHEADER => ['Authorization: ' . $request->authorization(), 'Accept: application/json'],
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SUPPRESS_CONNECT_HEADERS => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_FRESH_CONNECT => true,
            CURLOPT_FORBID_REUSE => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CONNECTTIMEOUT_MS => $request->timeoutMs,
            CURLOPT_TIMEOUT_MS => $request->timeoutMs,
            CURLOPT_ENCODING => '',
            CURLOPT_HEADERFUNCTION => static function ($handle, #[\SensitiveParameter] string $line) use (&$headers, &$status): int {
                if (preg_match('~^HTTP/\S+ (\d{3})~i', $line, $matches)) {
                    $headers = [];
                    $status = (int)$matches[1] >= 200 ? (int)$matches[1] : null;
                } elseif (str_contains($line, ':')) {
                    [$key, $value] = explode(':', $line, 2);
                    $headers[strtolower($key)][] = trim($value);
                }
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => static function ($handle, #[\SensitiveParameter] string $chunk) use (&$body): int {
                $body .= $chunk;
                return strlen($chunk);
            },
            CURLOPT_NOPROGRESS => $cancellation === null,
            CURLOPT_PROGRESSFUNCTION => static function () use ($cancellation, &$abort, &$canceled): int {
                try {
                    $canceled = $cancellation?->isRequested() ?? false;
                    return $canceled ? 1 : 0;
                } catch (\Throwable $e) {
                    $abort = $e;
                    return 1;
                }
            },
        ];
        $errno = $this->execute !== null ? ($this->execute)($options) : self::perform($options);
        if ($abort !== null) {
            throw $abort;
        }
        // A final HTTP refusal remains actionable even if its body was truncated.
        if (!$canceled && $status !== null && $status >= 300) {
            return new HttpResponse($status, $headers, $body);
        }
        if ($canceled || $errno !== 0 || $status === null) {
            $meta = $status === null ? null : ResponseMeta::parse($status, $headers);
            $raw = $status === null && $body === '' ? null : $body;
            if ($canceled) {
                throw new CancellationError('Request canceled.', $meta, $raw);
            }
            if ($errno === CURLE_OPERATION_TIMEDOUT) {
                throw new TimeoutError('Request timed out.', $meta, $raw);
            }
            throw new NetworkError('Response delivery failed.', $meta, $raw);
        }
        return new HttpResponse($status, $headers, $body);
    }

    /** @param array<int, mixed> $options */
    private static function perform(#[\SensitiveParameter] array $options): int
    {
        $handle = curl_init();
        if (!$handle || !curl_setopt_array($handle, $options)) {
            throw new NetworkError('Unable to initialize HTTP transport.');
        }
        curl_exec($handle);
        return curl_errno($handle);
    }
}
