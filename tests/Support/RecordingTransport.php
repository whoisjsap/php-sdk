<?php
declare(strict_types=1);

namespace WhoisJsonApi\Tests\Support;

use WhoisJsonApi\Cancellation;
use WhoisJsonApi\Http\{HttpResponse, Request, Transport};

final class RecordingTransport implements Transport
{
    /** @var list<Request> */
    public array $requests = [];

    /** @var list<HttpResponse> */
    private array $queue;

    public function __construct(HttpResponse ...$queue)
    {
        $this->queue = $queue;
    }

    public function send(#[\SensitiveParameter] Request $request, ?Cancellation $cancellation): HttpResponse
    {
        $this->requests[] = $request;
        return array_shift($this->queue) ?? throw new \LogicException('Unexpected HTTP attempt.');
    }
}
