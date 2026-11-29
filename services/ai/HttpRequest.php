<?php
declare(strict_types=1);

namespace Icars\AI;

final class HttpRequest
{
    /** @param array<string,string> $headers */
    public function __construct(
        public readonly string $method,
        public readonly string $url,
        public readonly array $headers,
        public readonly string $body,
        public readonly float $timeout,
        public readonly float $connectTimeout
    ) {
    }

    /** Headers contain the API key: never expose them through var_dump / print_r. */
    public function __debugInfo(): array
    {
        return ['method' => $this->method, 'url' => $this->url, 'headers' => '[hidden]', 'body_bytes' => strlen($this->body)];
    }
}
