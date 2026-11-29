<?php
declare(strict_types=1);

namespace Icars\AI;

final class HttpResponse
{
    /** @param array<string,string> $headers lower-cased header names */
    public function __construct(
        public readonly int $status,
        public readonly array $headers,
        public readonly string $body,
        public readonly float $durationMs
    ) {
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }
}
