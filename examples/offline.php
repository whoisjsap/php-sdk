<?php
declare(strict_types=1);

use WhoisJsonApi\Client;
use WhoisJsonApi\Exception\AuthenticationError;
use WhoisJsonApi\Http\HttpResponse;
use WhoisJsonApi\Model\WhoisItemError;
use WhoisJsonApi\Tests\Support\RecordingTransport;

require __DIR__ . '/../vendor/autoload.php';

$cases = json_decode((string)file_get_contents(__DIR__ . '/../tests/fixtures/v1/cases.json'), true, flags: JSON_THROW_ON_ERROR);
$fixtures = array_column($cases, null, 'id');
$reply = static function (string $id) use ($fixtures): HttpResponse {
    $wire = $fixtures[$id]['response'];
    return new HttpResponse($wire['statusCode'], $wire['headers'], base64_decode($wire['bodyBase64']));
};

$last = $reply('history/unchanged');
$page = json_decode($last->body, flags: JSON_THROW_ON_ERROR);
$page->pagination->has_more = true;
$page->pagination->next_cursor = 'example+cursor';
$page->page_status = 'scan_limited';
$transport = new RecordingTransport(
    $reply('http/bearer_success'),
    $reply('bulk/mixed_cold'),
    $reply('dns/partial'),
    $reply('availability/no_records'),
    new HttpResponse(200, [], json_encode($page, JSON_THROW_ON_ERROR)),
    $last,
    $reply('constructed/invalid'),
    $reply('http/missing_token'),
);
$client = new Client('fixture-token', transport: $transport);
$result = $client->whois('example.co.uk');
echo $result->data->domain->domain, ' ', $result->data->registrar->name ?? 'unknown registrar', PHP_EOL;
echo $result->meta->statusCode, ' remaining ', $result->meta->rateLimitRemaining ?? 'unknown', PHP_EOL;
$original = json_decode($result->raw, flags: JSON_THROW_ON_ERROR);
if (!isset($original->extra)) {
    throw new LogicException('Missing extra registry fields.');
}

$batch = $client->bulkWhois($fixtures['bulk/mixed_cold']['input']);
foreach ($batch->data->domains as $item) {
    echo $item instanceof WhoisItemError ? $item->code : $item->domain->domain, PHP_EOL;
}
$dns = $client->dns('partial.test');
echo $dns->data->status, ' ', $dns->data->records['A'][0]->value, PHP_EOL;
echo $client->domainStatus('no-dns.com')->data->status, PHP_EOL;
$first = $client->whoisHistory('unchanged.com', limit: 20);
if ($first->data->pagination->hasMore) {
    $next = $client->whoisHistory('unchanged.com', limit: 20, cursor: $first->data->pagination->nextCursor);
    echo $next->data->pageStatus, PHP_EOL;
}
$ssl = $client->sslCertificate('api.example.com');
echo $ssl->data->status, ' ', $ssl->data->certificate->daysRemaining, PHP_EOL;
try {
    $client->whois('example.com');
    throw new LogicException('Expected an authentication error.');
} catch (AuthenticationError $error) {
    echo $error->getMessage(), PHP_EOL;
}
