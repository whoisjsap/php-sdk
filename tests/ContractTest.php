<?php
declare(strict_types=1);

namespace WhoisJsonApi\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WhoisJsonApi\Client;
use WhoisJsonApi\Exception\SdkException;
use WhoisJsonApi\Http\HttpResponse;
use WhoisJsonApi\Tests\Support\RecordingTransport;

final class ContractTest extends TestCase
{
    private const DIR = __DIR__ . '/fixtures/v1/';

    public static function cases(): iterable
    {
        foreach (['cases.json', 'regressions.json'] as $name) {
            foreach (json_decode(file_get_contents(self::DIR . $name), true, flags: JSON_THROW_ON_ERROR) as $case) {
                yield $case['id'] => [$case];
            }
        }
    }

    public function testManifest(): void
    {
        $file = self::DIR . 'manifest.json';
        self::assertSame('f175beeaeeabb52177ad82dd2c694901b6c6724bf28e8ca20014eb423c4327aa', hash_file('sha256', $file));
        $manifest = json_decode(file_get_contents($file), true);
        self::assertSame('1.1.0', $manifest['version']);
        foreach ($manifest['sha256'] as $name => $hash) {
            self::assertSame($hash, hash_file('sha256', self::DIR . $name));
        }
        $ids = array_keys(iterator_to_array(self::cases()));
        self::assertCount(42, $ids);
        self::assertSame($manifest['ids'], $ids);
    }

    #[DataProvider('cases')]
    public function testOperation(array $case): void
    {
        $expected = $case['expected'];
        $wire = $case['response'] ?? null;
        $raw = $wire ? base64_decode($wire['bodyBase64'], true) : null;
        $transport = $wire ? new RecordingTransport(new HttpResponse($wire['statusCode'], $wire['headers'], $raw))
            : new RecordingTransport();
        $client = new Client('fixture-token', transport: $transport);
        try {
            $result = $client->{$case['operation']}($case['input'], ...$case['options']);
            self::assertArrayHasKey('data', $expected);
            self::compare($expected['data'], $result->data);
        } catch (SdkException $result) {
            self::assertSame($expected['error'] ?? 'success', (new \ReflectionClass($result))->getShortName());
            self::assertSame($expected['code'] ?? null, $result->serviceCode);
            self::assertSame($expected['serviceMessage'] ?? null, $result->serviceMessage);
        }
        self::assertSame($raw, $result->raw);
        self::assertEquals($expected['meta'] ?? null, $result->meta ? array_filter(
            (array)$result->meta, static fn($value) => $value !== null
        ) : null);
        self::assertCount($expected['attempts'], $transport->requests);
        if ($expected['attempts']) {
            $request = $transport->requests[0];
            $want = $case['request'];
            self::assertSame('GET', $want['method']);
            $query = http_build_query($want['query'], '', '&', PHP_QUERY_RFC3986);
            self::assertSame('https://whoisjsonapi.com' . $want['path'] . ($query === '' ? '' : '?' . $query), $request->url);
            self::assertSame($want['authorization'], $request->authorization());
        }
    }

    private static function compare(mixed $expected, mixed $actual): void
    {
        if (!is_array($expected)) {
            self::assertSame($expected, $actual);
            return;
        }
        if (is_array($actual)) {
            self::assertSame(array_keys($expected), array_keys($actual));
        }
        foreach ($expected as $key => $value) {
            if (is_array($actual)) {
                self::compare($value, $actual[$key]);
            } elseif ($key !== 'extra') {
                $name = lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', $key))));
                self::assertObjectHasProperty($name, $actual);
                self::compare($value, $actual->$name);
            }
        }
    }
}
