<?php
declare(strict_types=1);

namespace Icars\AI;

/**
 * What every public AIService method returns. The AI layer never throws to its callers:
 * check $result->ok, then use ->data (validated) or ->error (safe to display).
 */
final class AIResult implements \JsonSerializable
{
    private function __construct(
        public readonly bool $ok,
        public readonly array $data,
        public readonly ?array $error,
        public readonly array $meta
    ) {
    }

    public static function ok(array $data, array $meta): self
    {
        return new self(true, $data, null, $meta);
    }

    public static function fail(AIException $e, array $meta): self
    {
        return new self(false, [], [
            'code'        => $e->errorCode,
            'message'     => $e->getMessage(),
            'retryable'   => $e->isRetryable(),
            'http_status' => $e->httpStatus,
            'detail'      => $e->details['provider_message'] ?? ($e->details['validation_errors'] ?? null),
        ], $meta);
    }

    public function errorCode(): ?string
    {
        return $this->error['code'] ?? null;
    }

    public function jsonSerialize(): array
    {
        return ['ok' => $this->ok, 'data' => $this->data, 'error' => $this->error, 'meta' => $this->meta];
    }
}
