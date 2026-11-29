<?php
declare(strict_types=1);

namespace Icars\AI\Providers;

use Icars\AI\AIConfig;
use Icars\AI\AIException;
use Icars\AI\HttpRequest;

/**
 * One adapter per wire format. To support a new AI provider, implement this interface and register it
 * in ProviderFactory; nothing else in ICARS changes.
 */
interface ProviderInterface
{
    public function name(): string;

    /** Request options this provider understands, with their defaults taken from the config. */
    public function defaultOptions(AIConfig $config): array;

    /** Build the HTTP request. $opts may have been adjusted by suggestAdjustment(). */
    public function buildRequest(AIConfig $config, string $system, string $user, array $opts, float $timeout): HttpRequest;

    /** Parse a 2xx response into text + finish reason + token usage. @throws AIException when the envelope is unusable */
    public function parseResponse(int $status, array $headers, string $body): ProviderReply;

    /** Convert a non-2xx response into a classified AIException. */
    public function mapError(int $status, array $headers, string $body): AIException;

    /**
     * Some compatible servers reject optional parameters. Given a bad_request error, return adjusted options
     * (e.g. without response_format) to retry with, or null if nothing can be adjusted.
     */
    public function suggestAdjustment(AIException $error, array $opts): ?array;
}
