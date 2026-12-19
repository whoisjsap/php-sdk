<?php
declare(strict_types=1);

namespace WhoisJsonApi\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WhoisJsonApi\Client;
use WhoisJsonApi\Exception\{ApiError, AuthenticationError, RateLimitError, ResponseError, SdkException, ValidationError};
use WhoisJsonApi\Http\HttpResponse;
use WhoisJsonApi\Tests\Support\RecordingTransport;

final class ClientTest extends TestCase
{
    private const BODY = ' {"domain":{"domain":"example.com","dnssec":false,"created_date":"unusual"},"registrar":null,"new":1} ';

    public static function invalidInputs(): iterable
    {
        yield ['whois', ['domains']];
        yield ['whois', ['a/b']];
        yield ['whois', ['..']];
        yield ['whois', ["\xff"]];
        yield ['bulkWhois', [array_fill(0, 21, 'example.com')]];
        yield ['bulkWhois', [['a,b']]];
        yield ['bulkWhois', [['   ']]];
        yield ['bulkWhois', [[2 => 'example.com']]];
        yield ['dns', ['example.com', []]];
        yield ['dns', ['example.com', ['A,MX']]];
        foreach (['127.0.0.1', 'https://example.com', '', 'host.test:80', '[::1]', 'a.test/', 'a_b.test'] as $host) {
            yield ['sslCertificate', [$host]];
        }
        foreach ([['limit' => 0], ['limit' => 101], ['cursor' => ''], ['cursor' => str_repeat('x', 2049)],
            ['from' => '2026-02-29T00:00:00Z'], ['to' => '2026-02-01T00:00:00.1234Z'],
            ['from' => '2026-01-01T00:00:00Z', 'to' => '2026-01-01T01:00:00+02:00']] as $options) {
            yield ['whoisHistory', ['example.com', ...$options]];
        }
    }

    #[DataProvider('invalidInputs')]
    public function testNoAttemptOnRejection(string $method, array $args): void
    {
        $transport = new RecordingTransport();
        try {
            (new Client('secret', transport: $transport))->$method(...$args);
            self::fail('Expected rejection');
        } catch (ValidationError $error) {
            self::assertNull($error->meta);
            self::assertNull($error->raw);
            self::assertSame([], $transport->requests);
        }
    }

    public function testConstructorValidation(): void
    {
        foreach ([[''], ["token\r\nX: bad"], ['a b'], ['key', 0], ['key', INF], ['key', NAN], ['key', 1e10]] as $args) {
            try {
                new Client(...$args);
                self::fail('Invalid client configuration accepted');
            } catch (ValidationError $error) {
                self::assertNull($error->meta);
            }
        }
    }

    public function testMetadataAndSparseFields(): void
    {
        $transport = new RecordingTransport(
            new HttpResponse(200, ['X-rate-limit-remaining' => '0', 'x-rate-limit-reset' => '42',
                'X-Rate-Limit-Limit' => '100', 'retry-after' => 'Tue, 15 Nov 1994 12:45:26 GMT'], self::BODY),
            new HttpResponse(200, ['X-Rate-Limit-Remaining' => '-1', 'X-Rate-Limit-Limit' => ['1', '2'],
                'X-Rate-Limit-Reset' => str_repeat('9', 25), 'X-Requests-Remaining' => '17'], self::BODY)
        );
        $client = new Client('secret', transport: $transport);
        $a = $client->whois('例子.test');
        $b = $client->whois('example.com');
        self::assertStringEndsWith('/%E4%BE%8B%E5%AD%90.test', $transport->requests[0]->url);
        self::assertNotSame($a->meta, $b->meta);
        self::assertSame(0, $a->meta->rateLimitRemaining);
        self::assertSame(42, $a->meta->rateLimitReset);
        self::assertSame('Tue, 15 Nov 1994 12:45:26 GMT', $a->meta->retryAfter);
        self::assertNull($b->meta->rateLimitRemaining);
        self::assertNull($b->meta->rateLimitLimit);
        self::assertNull($b->meta->rateLimitReset);
        self::assertTrue($a->data->has('registrar'));
        self::assertFalse($a->data->has('billing'));
        self::assertNull($a->data->registrar);
        self::assertSame('unusual', $a->data->domain->createdDate);
        self::assertFalse($a->data->domain->dnssec);
        self::assertSame(self::BODY, $a->raw);
    }

    private static function body(string $id): object
    {
        foreach (ContractTest::cases() as $name => [$case]) {
            if ($id === $name) {
                return json_decode(base64_decode($case['response']['bodyBase64']));
            }
        }
        throw new \LogicException();
    }

    public function testDnsFallback(): void
    {
        $body = json_encode(self::body('dns/partial'));
        $headers = ['x-requests-remaining' => '0'];
        $client = new Client('secret', transport: new RecordingTransport(
            new HttpResponse(200, $headers, $body),
            new HttpResponse(200, $headers + ['X-Rate-Limit-Remaining' => 'bad'], $body),
            new HttpResponse(200, $headers + ['X-Rate-Limit-Remaining' => '1'], $body),
        ));
        self::assertSame(0, $client->dns('example.com')->meta->rateLimitRemaining);
        self::assertNull($client->dns('example.com')->meta->rateLimitRemaining);
        self::assertSame(1, $client->dns('example.com')->meta->rateLimitRemaining);
    }

    public function testHistoryContinuationIsExplicit(): void
    {
        $page = self::body('history/unchanged');
        $last = json_encode($page);
        $page->page_status = 'scan_limited';
        $page->pagination->has_more = true;
        $page->pagination->next_cursor = 'a+b&c=/';
        $transport = new RecordingTransport(new HttpResponse(200, [], json_encode($page)), new HttpResponse(200, [], $last));
        $client = new Client('secret', transport: $transport);
        $args = ['unchanged.com', '2025-04-01T01:00:00+01:00', '2026-04-01T00:00:00.123Z', 20];
        $first = $client->whoisHistory(...$args)->data;
        self::assertCount(1, $transport->requests);
        self::assertSame([], $first->events);
        self::assertTrue($first->pagination->hasMore);
        $next = $client->whoisHistory(...$args, cursor: $first->pagination->nextCursor);
        self::assertFalse($next->data->pagination->hasMore);
        self::assertStringContainsString('%2B01%3A00', $transport->requests[0]->url);
        self::assertSame($transport->requests[0]->url . '&cursor=a%2Bb%26c%3D%2F', $transport->requests[1]->url);
    }

    public function testBulkBoundaries(): void
    {
        foreach ([1, 20] as $size) {
            $body = json_encode(['domains' => array_fill(0, $size, json_decode(self::BODY))]);
            $transport = new RecordingTransport(new HttpResponse(200, [], $body));
            $result = (new Client('secret', transport: $transport))->bulkWhois(array_fill(0, $size, 'example.com'));
            self::assertCount($size, $result->data->domains);
            self::assertCount(1, $transport->requests);
        }
    }

    public static function badResponses(): iterable
    {
        foreach (['{', '[]', '{"domain":{}}', '{"domain":{"domain":"a","dnssec":0}}', "\xff"] as $body) {
            yield ['whois', 'example.com', $body];
        }
        yield ['bulkWhois', ['example.com'], '{"domains":[]}'];
        yield ['domainStatus', 'example.com', '{"domain":"example.com","status":"available"}'];
        $ssl = self::body('constructed/valid');
        unset($ssl->certificate->issuer->common_name);
        yield ['sslCertificate', 'api.example.com', json_encode($ssl)];
        $page = self::body('history/unchanged');
        $page->observation->values->{'domain.dnssec'} = (object)['state' => 'present'];
        yield ['whoisHistory', 'example.com', json_encode($page)];
    }

    #[DataProvider('badResponses')]
    public function testInvalidSuccess(string $method, mixed $input, string $body): void
    {
        $transport = new RecordingTransport(new HttpResponse(200, [], $body));
        try {
            (new Client('secret', transport: $transport))->$method($input);
            self::fail('Malformed response accepted');
        } catch (ResponseError $e) {
            self::assertSame($body, $e->raw);
            self::assertSame(200, $e->meta->statusCode);
        }
    }

    public function testHttpFailuresAndSafeOutput(): void
    {
        $secret = 'private-credential';
        foreach ([401 => AuthenticationError::class, 302 => ApiError::class, 400 => ApiError::class,
                  429 => RateLimitError::class, 503 => ApiError::class] as $status => $class) {
            $body = $status === 401 ? '<html>body-marker</html>' : '{"message":"private-credential body-marker","code":"0"}';
            $transport = new RecordingTransport(new HttpResponse($status, ['Retry-After' => '5'], $body));
            $client = new Client($secret, transport: $transport);
            try {
                $client->whois('example.com');
                self::fail('Failure accepted');
            } catch (SdkException $e) {
                self::assertInstanceOf($class, $e);
                self::assertSame($body, $e->raw);
                self::assertSame($status === 401 ? null : '0', $e->serviceCode);
                self::assertSame('5', $e->meta->retryAfter);
                self::assertStringNotContainsString($secret, (string)$e->serviceMessage);
                $objects = [$e, $client, $transport->requests[0]];
                $log = (string)$e . print_r($objects, true) . json_encode($objects);
                self::assertStringNotContainsString('body-marker', $log);
                self::assertStringNotContainsString($secret, $log);
                self::assertCount(1, $transport->requests);
            }
        }
        $client = new Client($secret, transport: new RecordingTransport(new HttpResponse(200, [], self::BODY)));
        $response = $client->whois('example.com');
        self::assertStringNotContainsString('unusual', print_r($response, true) . json_encode($response));
    }
}
