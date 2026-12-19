# WhoisJSONAPI PHP SDK

[![PHP SDK CI](https://github.com/whoisjsap/php-sdk/actions/workflows/ci.yml/badge.svg?event=push&branch=main)](https://github.com/whoisjsap/php-sdk/actions/workflows/ci.yml)
[![Latest version](https://img.shields.io/github/v/tag/whoisjsap/php-sdk?sort=semver&label=version)](https://github.com/whoisjsap/php-sdk/tags)

Use one synchronous client per credential for the six v1 lookups. Requires PHP 8.2 or later within PHP 8, with cURL and intl. The test matrix covers PHP 8.2–8.5.

## Installation and first lookup

Install [whoisjsonapi/php-sdk](https://packagist.org/packages/whoisjsonapi/php-sdk) with Composer.

```sh
composer require whoisjsonapi/php-sdk
```

To try the source checkout, run `composer install` followed by `composer examples`. The offline example in `examples/offline.php` uses synthetic responses for all six operations and requires no token.

For a live lookup, set `WHOISJSONAPI_TOKEN` in your server environment. The client requires the token explicitly. Keep it out of application logs and browser code.

```php
<?php
require 'vendor/autoload.php';

use WhoisJsonApi\Client;
use WhoisJsonApi\Exception\RateLimitError;
use WhoisJsonApi\Exception\SdkException;

$client = new Client(getenv('WHOISJSONAPI_TOKEN') ?: '', timeoutSeconds: 30.0);
try {
    $result = $client->whois('example.com');
    echo $result->data->domain->domain, PHP_EOL;
    echo $result->data->registrar->name ?? 'Unknown registrar', PHP_EOL;
    echo $result->meta->rateLimitRemaining ?? 'Unknown balance', PHP_EOL;
    $wire = json_decode($result->raw, flags: JSON_THROW_ON_ERROR);
} catch (RateLimitError $error) {
    echo 'Quota exceeded', PHP_EOL;
} catch (SdkException $error) {
    echo $error->getMessage(), PHP_EOL;
}
```

A successful call returns `Response<T>`. Its readonly `data` property contains a typed model under `WhoisJsonApi\Model`. The PHP names use camelCase. `raw` contains the original binary-safe body after HTTP content decoding, including unknown fields. Treat bodies and service details as sensitive. Default debug and JSON summaries omit the body.

Each call has separate `meta` with HTTP `statusCode`, optional integer `rateLimitLimit`, `rateLimitRemaining`, `rateLimitReset` and optional string `retryAfter`. Zero is a real balance. Missing or malformed numeric headers yield null. DNS can report remaining requests through a second header. Reset can be the current timestamp, so it cannot reliably predict renewal.

## Operations

| Call | Typed data | Behavior |
| --- | --- | --- |
| `whois('example.com')` | WhoisRecord | Registry dates stay strings. Registrar and contacts can be absent or null. Use `$result->data->has('registrar')` to check whether the wire key existed. |
| `bulkWhois(['example.com', 'example.net'])` | WhoisBatch | Send 1–20 names in a list. One batch preserves order, duplicates and per-item errors. |
| `dns('example.com', types: ['A', 'MX'])` | DnsLookup | Omit types for server defaults. A, AAAA, MX, NS, TXT, CNAME, SOA and CAA are supported. Inspect records by type and warnings even on partial answers. success, partial, no_data and nxdomain are data. |
| `domainStatus('example.com')` | DomainStatus | Reports active or inactive. An inactive domain may still be registered. The legacy HTTP 200 invalid-domain error raises ValidationError. |
| `whoisHistory('example.com', limit: 20)` | HistoryPage | One page with events, observation, coverage, historyStatus, pageStatus and pagination. |
| `sslCertificate('api.example.com')` | SslCertificateLookup | Pass the exact hostname, including subdomains. A completed check may return invalid with issues and negative days remaining. HTTP 424 raises ApiError. |

For mixed batches and expired certificates, inspect the returned data.

```php
$batch = $client->bulkWhois(['example.com', 'missing.test']);
foreach ($batch->data->domains as $item) {
    echo $item instanceof WhoisJsonApi\Model\WhoisItemError
        ? $item->code : $item->domain->domain;
    echo PHP_EOL;
}

$ssl = $client->sslCertificate('api.example.com');
if ($ssl->data->status === 'invalid') {
    echo implode(', ', $ssl->data->issues), PHP_EOL;
}
```

### Explicit history pagination

Optional `from` and `to` timestamps require seconds and a timezone, with up to three fractional digits. Use a limit of 1–100 (default 20). Even a page without events can have more results. To request another page, keep the same domain, filters and limit and pass the cursor unchanged.

```php
$first = $client->whoisHistory('example.com', from: '2025-01-01T00:00:00Z', limit: 20);
if ($first->data->pagination->hasMore) {
    // This additional successful page costs another 50 credits.
    $next = $client->whoisHistory('example.com', from: '2025-01-01T00:00:00Z',
        limit: 20, cursor: $first->data->pagination->nextCursor);
}
```

## Costs, timeouts and cancellation

The client uses verified HTTPS and makes one attempt. It never follows redirects, splits a batch, retries or fetches subsequent pages automatically. The default total timeout is 30 seconds. A timeout or interrupted response can occur after billing. Retrying can spend credits again.

- Accepted WHOIS, bulk WHOIS, DNS and status requests usually cost one credit each, including a whole batch. Status refusals can also increment usage.
- Each successful history page costs 50 credits, including empty pages. Non-2xx history responses cost zero.
- Account-attributable SSL requests cost one credit except HTTP 500 and 503. This includes 400, 424 and 429.

All methods take an optional final `cancellation` argument. Pass `new WhoisJsonApi\Cancellation(fn(): bool => $job->isCancelled())` with your own job object. The check runs before dispatch and during cURL progress. Returning true raises CancellationError. Throwing your own exception preserves it. A blocking resolver may delay cancellation.

## Errors and testing

Catch `WhoisJsonApi\Exception\SdkException` or one of its subclasses. Inspect `meta`, `serviceCode`, `serviceMessage` and `raw` when available. Local failures have no HTTP metadata. Avoid logging raw bodies or service text.

| Exception | Meaning |
| --- | --- |
| ValidationError | Local rejection or recognized service input error |
| AuthenticationError / PermissionError / RateLimitError | HTTP 401 / 403 / 429 |
| ApiError | Other HTTP failures, including SSL target failures |
| NetworkError / TimeoutError | Failed delivery or client deadline |
| ResponseError | Invalid JSON or unexpected success structure |
| CancellationError | Caller requested cancellation |

To test without HTTP, inject a trusted `WhoisJsonApi\Http\Transport` through the client's `transport` argument. It receives the bearer credential and must enforce one GET, TLS, timeouts, cancellation and no redirects. From the source checkout run `composer test`, `composer analyse`, `composer examples` and `sh tests/archive.sh`. The archive check also needs ext-zip. The shared synthetic contract suite is pinned to version 1.1.0.
