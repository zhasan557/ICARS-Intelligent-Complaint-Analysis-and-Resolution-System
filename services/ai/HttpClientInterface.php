<?php
declare(strict_types=1);

namespace Icars\AI;

interface HttpClientInterface
{
    /**
     * Perform the request and return ANY HTTP response (including 4xx/5xx).
     * @throws AIException for transport failures (timeout, DNS, TLS, oversized response)
     */
    public function send(HttpRequest $request): HttpResponse;
}
