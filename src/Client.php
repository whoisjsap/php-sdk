<?php
declare(strict_types=1);

namespace WhoisJsonApi;

use WhoisJsonApi\Exception\{ResponseError, ValidationError};
use WhoisJsonApi\Http\{CurlTransport, Request, Transport};
use WhoisJsonApi\Internal\{Failure, Input};
use WhoisJsonApi\Internal\Decode\{Dns, History, Shape, Ssl, Whois};
use WhoisJsonApi\Model\{DnsLookup, DomainStatus, HistoryPage, SslCertificateLookup, WhoisBatch, WhoisRecord};

final readonly class Client
{
    private Transport $transport;
    private int $timeoutMs;

    public function __construct(
        #[\SensitiveParameter] private string $token,
        float $timeoutSeconds = 30.0,
        ?Transport $transport = null,
    ) {
        if (!preg_match('/^[\x21-\x7e]+$/D', $token)) {
            throw new ValidationError('Expected a nonempty bearer token without whitespace.');
        }
        if (!is_finite($timeoutSeconds) || $timeoutSeconds <= 0 || $timeoutSeconds * 1000 > 2147483647) {
            throw new ValidationError('Invalid request timeout.');
        }
        $this->timeoutMs = (int)ceil($timeoutSeconds * 1000);
        $this->transport = $transport ?? new CurlTransport();
    }

    /** @return Response<WhoisRecord> */
    public function whois(string $domain, ?Cancellation $cancellation = null): Response
    {
        return $this->get(Input::segment($domain, 'domains'), [], Whois::whoisRecord(...), $cancellation);
    }

    /**
     * @param list<string> $domains
     * @return Response<WhoisBatch>
     */
    public function bulkWhois(array $domains, ?Cancellation $cancellation = null): Response
    {
        return $this->get('domains', ['d' => Input::joined($domains)], static function (\stdClass $row) use ($domains) {
            $batch = Whois::whoisBatch($row);
            Shape::expect(count($batch->domains) === count($domains));
            return $batch;
        }, $cancellation);
    }

    /**
     * @param list<string>|null $types
     * @return Response<DnsLookup>
     */
    public function dns(string $domain, ?array $types = null, ?Cancellation $cancellation = null): Response
    {
        $query = $types === null ? [] : ['types' => Input::joined($types, true)];
        return $this->get('dns/' . Input::segment($domain, 'history'), $query, Dns::dnsLookup(...), $cancellation, dns: true);
    }

    /** @return Response<DomainStatus> */
    public function domainStatus(string $domain, ?Cancellation $cancellation = null): Response
    {
        return $this->get('status/' . Input::segment($domain, 'history'), [], Dns::domainStatus(...), $cancellation, status: true);
    }

    /** @return Response<HistoryPage> */
    public function whoisHistory(
        string $domain,
        ?string $from = null,
        ?string $to = null,
        ?int $limit = null,
        ?string $cursor = null,
        ?Cancellation $cancellation = null,
    ): Response {
        return $this->get(Input::segment($domain, 'ssl') . '/history', Input::history($from, $to, $limit, $cursor),
            History::historyPage(...), $cancellation);
    }

    /** @return Response<SslCertificateLookup> */
    public function sslCertificate(string $hostname, ?Cancellation $cancellation = null): Response
    {
        return $this->get('ssl/' . Input::hostname($hostname), [], Ssl::sslCertificateLookup(...), $cancellation);
    }

    /**
     * @template T of object
     * @param array<string, string|int> $query
     * @param \Closure(\stdClass): T $decode
     * @return Response<T>
     */
    private function get(
        string $path,
        array $query,
        \Closure $decode,
        ?Cancellation $cancellation,
        bool $dns = false,
        bool $status = false,
    ): Response {
        $url = 'https://whoisjsonapi.com/v1/' . $path;
        if ($query) {
            $url .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        }
        $cancellation?->check();
        $http = $this->transport->send(new Request($url, $this->token, $this->timeoutMs), $cancellation);
        $meta = ResponseMeta::parse($http->status, $http->headers, $dns);
        if ($http->status < 200 || $http->status >= 300) {
            Failure::raise($meta, $http->body, $this->token);
        }
        try {
            $row = json_decode($http->body, false, 512, JSON_THROW_ON_ERROR);
            Shape::expect($row instanceof \stdClass);
            if ($http->status === 200 && $status
                && ($row->error ?? null) === 'domain whois data is invalid') {
                throw new ValidationError('Service rejected the domain.', $meta, $http->body, $row->error);
            }
            Shape::noErrors($row);
            $data = $decode($row);
        } catch (\JsonException|\UnexpectedValueException|\TypeError) {
            throw new ResponseError('Invalid API response.', $meta, $http->body);
        }
        return new Response($data, $meta, $http->body);
    }

    /** @return array<string, int> */
    public function __debugInfo(): array
    {
        return ['timeoutMs' => $this->timeoutMs];
    }

    public function __serialize(): never
    {
        throw new \LogicException('Clients cannot be serialized.');
    }
}
