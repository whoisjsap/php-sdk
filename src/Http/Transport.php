<?php
declare(strict_types=1);

namespace WhoisJsonApi\Http;

use WhoisJsonApi\Cancellation;

interface Transport
{
    /** Send exactly one authenticated GET. Never follow redirects. */
    public function send(#[\SensitiveParameter] Request $request, ?Cancellation $cancellation): HttpResponse;
}
