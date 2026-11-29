<?php
declare(strict_types=1);

namespace Icars\AI;

/**
 * Stops hammering a provider that is down. After N consecutive transient failures the circuit OPENS for a
 * cool-down period and calls fail instantly (no waiting on timeouts). After the cool-down one call is let
 * through ("half-open"): success closes the circuit, failure re-opens it.
 */
final class CircuitBreaker
{
    private \Closure $clock;

    public function __construct(private AIState $state, private int $threshold = 5, private int $cooldown = 30, ?callable $clock = null)
    {
        $this->clock = $clock ? \Closure::fromCallable($clock) : static fn(): int => time();
    }

    /** @throws AIException CIRCUIT while open */
    public function assertCallable(): void
    {
        $c   = $this->state->read()['circuit'] ?? [];
        $now = ($this->clock)();
        if (($c['opened_until'] ?? 0) > $now) {
            throw new AIException(AIException::CIRCUIT, null, null, ['retry_after' => $c['opened_until'] - $now]);
        }
    }

    public function recordSuccess(): void
    {
        $this->state->update(static function (array $d): array {
            $d['circuit'] = ['failures' => 0, 'opened_until' => 0];
            return $d;
        });
    }

    public function recordFailure(string $code): void
    {
        $now = ($this->clock)();
        $this->state->update(function (array $d) use ($now, $code): array {
            $failures = (int)($d['circuit']['failures'] ?? 0) + 1;
            $d['circuit'] = [
                'failures'     => $failures,
                'opened_until' => $failures >= $this->threshold ? $now + $this->cooldown : 0,
                'last_error'   => $code,
                'last_failure' => $now,
            ];
            return $d;
        });
    }

    public function status(): array
    {
        $c   = $this->state->read()['circuit'] ?? [];
        $now = ($this->clock)();
        $open = ($c['opened_until'] ?? 0) > $now;
        return ['state' => $open ? 'open' : 'closed', 'consecutive_failures' => (int)($c['failures'] ?? 0),
                'reopens_in' => $open ? $c['opened_until'] - $now : 0, 'last_error' => $c['last_error'] ?? null];
    }
}
