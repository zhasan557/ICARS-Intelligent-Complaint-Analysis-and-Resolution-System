<?php
declare(strict_types=1);

namespace Icars\AI;

/**
 * Every failure of the AI layer is an AIException with a stable machine code.
 * getMessage() is always a SAFE, human-readable message (never contains secrets or raw provider text);
 * provider detail, if any, is in $details (already scrubbed by AIRedactor).
 */
final class AIException extends \RuntimeException
{
    public const CONFIG       = 'config_missing';
    public const AUTH         = 'auth_failed';
    public const RATE         = 'rate_limited';
    public const TIMEOUT      = 'timeout';
    public const CONNECT      = 'connection_failed';
    public const SSL          = 'ssl_error';
    public const SERVER       = 'server_error';
    public const BAD_REQUEST  = 'bad_request';
    public const UNEXPECTED   = 'unexpected_response';
    public const EMPTY        = 'empty_response';
    public const TRUNCATED    = 'truncated';
    public const BLOCKED      = 'content_blocked';
    public const INVALID_JSON = 'invalid_json';
    public const SCHEMA       = 'schema_invalid';
    public const CIRCUIT      = 'circuit_open';
    public const TOO_LARGE    = 'response_too_large';

    private const MESSAGES = [
        self::CONFIG       => 'AI is not configured. Set AI_API_URL, AI_API_KEY and AI_MODEL in config/config.php.',
        self::AUTH         => 'The AI provider rejected the credentials. Check AI_API_KEY and that the key may use AI_MODEL.',
        self::RATE         => 'The AI provider is rate limiting requests. Please try again shortly.',
        self::TIMEOUT      => 'The AI provider did not respond in time.',
        self::CONNECT      => 'Could not connect to the AI provider. Check AI_API_URL and the server\'s internet access.',
        self::SSL          => 'The secure connection to the AI provider failed (certificate problem). On XAMPP set curl.cainfo in php.ini.',
        self::SERVER       => 'The AI provider is temporarily unavailable.',
        self::BAD_REQUEST  => 'The AI provider rejected the request. Check AI_MODEL and AI_API_URL.',
        self::UNEXPECTED   => 'The AI provider returned an unexpected response.',
        self::EMPTY        => 'The AI returned an empty answer.',
        self::TRUNCATED    => 'The AI answer was cut off before it was complete.',
        self::BLOCKED      => 'The AI declined to process this content.',
        self::INVALID_JSON => 'The AI answer was not valid JSON.',
        self::SCHEMA       => 'The AI answer did not match the required format.',
        self::CIRCUIT      => 'The AI service is paused after repeated failures and will be retried automatically shortly.',
        self::TOO_LARGE    => 'The AI provider returned an unexpectedly large response.',
    ];

    /** Codes that are worth trying again later (a caller may queue a retry). */
    private const RETRYABLE = [self::RATE, self::TIMEOUT, self::CONNECT, self::SERVER, self::EMPTY,
                               self::TRUNCATED, self::INVALID_JSON, self::SCHEMA, self::CIRCUIT];

    public function __construct(
        public readonly string $errorCode,
        ?string $message = null,
        public readonly ?int $httpStatus = null,
        public readonly array $details = [],
        ?\Throwable $previous = null
    ) {
        parent::__construct($message ?? self::MESSAGES[$errorCode] ?? 'The AI request failed.', 0, $previous);
    }

    public function isRetryable(): bool
    {
        return in_array($this->errorCode, self::RETRYABLE, true) && empty($this->details['quota']);
    }

    /** Provider/network trouble: drives the circuit breaker and exponential backoff. */
    public function isTransient(): bool
    {
        return in_array($this->errorCode, [self::TIMEOUT, self::CONNECT, self::SERVER, self::RATE], true) && empty($this->details['quota']);
    }

    /** The provider answered, but the answer was unusable: eligible for ONE "repair" retry. */
    public function isContentError(): bool
    {
        return in_array($this->errorCode, [self::EMPTY, self::TRUNCATED, self::INVALID_JSON, self::SCHEMA], true);
    }

    public function retryAfter(): ?float
    {
        return isset($this->details['retry_after']) ? (float)$this->details['retry_after'] : null;
    }
}
