<?php
declare(strict_types=1);

namespace WhoisJsonApi\Tests;

use PHPUnit\Framework\TestCase;
use WhoisJsonApi\{Cancellation, Client};
use WhoisJsonApi\Exception\{CancellationError, NetworkError, SdkException, TimeoutError};
use WhoisJsonApi\Http\CurlTransport;
use WhoisJsonApi\Tests\Support\RecordingTransport;

final class TransportTest extends TestCase
{
    public function testOptionsAndChunks(): void
    {
        $transport = new CurlTransport(static function (array $options): int {
            self::assertTrue(curl_setopt_array(curl_init(), $options));
            self::assertTrue($options[CURLOPT_HTTPGET]);
            self::assertSame('https://whoisjsonapi.com/v1/example.com', $options[CURLOPT_URL]);
            self::assertContains('Authorization: Bearer fixture-token', $options[CURLOPT_HTTPHEADER]);
            self::assertSame(1250, $options[CURLOPT_TIMEOUT_MS]);
            self::assertSame(1250, $options[CURLOPT_CONNECTTIMEOUT_MS]);
            self::assertTrue($options[CURLOPT_SSL_VERIFYPEER]);
            self::assertSame(2, $options[CURLOPT_SSL_VERIFYHOST]);
            self::assertSame(CURLPROTO_HTTPS, $options[CURLOPT_PROTOCOLS]);
            self::assertFalse($options[CURLOPT_FOLLOWLOCATION]);
            self::assertTrue($options[CURLOPT_FRESH_CONNECT]);
            self::assertTrue($options[CURLOPT_FORBID_REUSE]);
            self::assertSame('', $options[CURLOPT_ENCODING]);
            $header = $options[CURLOPT_HEADERFUNCTION];
            $header(null, "HTTP/1.1 100 Continue\r\n");
            $header(null, "X-Rate-Limit-Remaining: 10\r\n");
            $header(null, "HTTP/1.1 200 OK\r\n");
            $header(null, "X-Rate-Limit-Remaining: 0\r\n");
            $options[CURLOPT_WRITEFUNCTION](null, ' {"domain":');
            $options[CURLOPT_WRITEFUNCTION](null, '{"domain":"example.com"}} ');
            return 0;
        });
        $result = (new Client('fixture-token', 1.25, $transport))->whois('example.com');
        self::assertSame(0, $result->meta->rateLimitRemaining);
        self::assertSame(' {"domain":{"domain":"example.com"}} ', $result->raw);
    }

    public function testNoRetryOnFailure(): void
    {
        foreach ([CURLE_OPERATION_TIMEDOUT => TimeoutError::class, CURLE_PARTIAL_FILE => NetworkError::class,
                  CURLE_COULDNT_CONNECT => NetworkError::class] as $errno => $class) {
            $calls = 0;
            $transport = new CurlTransport(static function (array $options) use (&$calls, $errno): int {
                $calls++;
                if ($errno !== CURLE_COULDNT_CONNECT) {
                    $options[CURLOPT_HEADERFUNCTION](null, "HTTP/1.1 200 OK\r\n");
                    $options[CURLOPT_WRITEFUNCTION](null, 'partial');
                }
                return $errno;
            });
            try {
                (new Client('fixture-token', transport: $transport))->whois('example.com');
                self::fail('Expected delivery error');
            } catch (SdkException $e) {
                self::assertInstanceOf($class, $e);
                self::assertSame($errno === CURLE_COULDNT_CONNECT ? null : 'partial', $e->raw);
                self::assertSame($errno === CURLE_COULDNT_CONNECT ? null : 200, $e->meta?->statusCode);
                self::assertSame(1, $calls);
            }
        }
    }

    public function testInterruptedRefusalKeepsStatus(): void
    {
        $transport = new CurlTransport(static function (array $options): int {
            $options[CURLOPT_HEADERFUNCTION](null, "HTTP/1.1 429 Too Many Requests\r\n");
            $options[CURLOPT_HEADERFUNCTION](null, "Retry-After: 7\r\n");
            $options[CURLOPT_WRITEFUNCTION](null, '<html>');
            return CURLE_PARTIAL_FILE;
        });
        try {
            (new Client('fixture-token', transport: $transport))->whois('example.com');
            self::fail('Expected quota refusal');
        } catch (\WhoisJsonApi\Exception\RateLimitError $e) {
            self::assertSame(429, $e->meta->statusCode);
            self::assertSame('7', $e->meta->retryAfter);
            self::assertSame('<html>', $e->raw);
        }
    }

    public function testMidTransferCancellationRetainsAvailableDetails(): void
    {
        $checks = 0;
        $cancellation = new Cancellation(static function () use (&$checks): bool {
            return ++$checks === 2;
        });
        $transport = new CurlTransport(static function (array $options): int {
            $options[CURLOPT_HEADERFUNCTION](null, "HTTP/1.1 200 OK\r\n");
            $options[CURLOPT_WRITEFUNCTION](null, 'partial');
            self::assertSame(1, $options[CURLOPT_PROGRESSFUNCTION]());
            return CURLE_ABORTED_BY_CALLBACK;
        });
        try {
            (new Client('fixture-token', transport: $transport))->whois('example.com', $cancellation);
            self::fail('Expected cancellation');
        } catch (CancellationError $e) {
            self::assertSame(200, $e->meta->statusCode);
            self::assertSame('partial', $e->raw);
            self::assertSame(2, $checks);
        }
    }

    public function testPreCanceled(): void
    {
        $transport = new RecordingTransport();
        $client = new Client('fixture-token', transport: $transport);
        try {
            $client->whois('example.com', new Cancellation(static fn() => true));
            self::fail('Expected cancellation');
        } catch (CancellationError $e) {
            self::assertNull($e->meta);
            self::assertCount(0, $transport->requests);
        }
    }

    public function testCallerExceptionSurvivesProgressCallback(): void
    {
        $calls = 0;
        $signal = new \RuntimeException('stop');
        $cancellation = new Cancellation(static function () use (&$calls, $signal): bool {
            if (++$calls > 1) {
                throw $signal;
            }
            return false;
        });
        $transport = new CurlTransport(static function (array $options): int {
            self::assertFalse($options[CURLOPT_NOPROGRESS]);
            self::assertSame(1, $options[CURLOPT_PROGRESSFUNCTION]());
            return CURLE_ABORTED_BY_CALLBACK;
        });
        try {
            (new Client('fixture-token', transport: $transport))->whois('example.com', $cancellation);
            self::fail('Expected caller exception');
        } catch (\RuntimeException $e) {
            self::assertSame($signal, $e);
            self::assertSame(2, $calls);
        }
    }
}
