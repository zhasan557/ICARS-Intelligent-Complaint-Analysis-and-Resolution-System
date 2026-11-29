<?php
declare(strict_types=1);

namespace Icars\AI;

use Icars\AI\Providers\OpenAICompatibleProvider;
use Icars\AI\Providers\ProviderFactory;
use Icars\AI\Providers\ProviderInterface;

/**
 * The single entry point to AI in ICARS:
 *
 *     AIService  ->  ProviderInterface adapter  ->  HttpClientInterface (cURL)  ->  external AI API
 *
 * Every public method returns an AIResult and never throws. Results are only ok when the answer was parsed
 * AND passed strict validation, so callers can store ->data without further checks.
 *
 * Failure handling:
 *   timeout / connection / 5xx / 429  -> exponential backoff with jitter (honours Retry-After), up to max_attempts,
 *                                        bounded by total_timeout; consecutive failures open a circuit breaker
 *   unusable answer (bad JSON, schema, truncated, empty) -> ONE "repair" retry with a stricter instruction
 *   401/403, 400/404, quota exhausted, blocked content   -> fail immediately (retrying cannot help)
 */
final class AIService
{
    private \Closure $sleeper;
    private \Closure $clock;

    public function __construct(
        private AIConfig $config,
        private ProviderInterface $provider,
        private HttpClientInterface $http,
        private AIRequestLogger $logger,
        private CircuitBreaker $circuit,
        private AIState $state,
        ?callable $sleeper = null,
        ?callable $clock = null
    ) {
        $this->sleeper = $sleeper ? \Closure::fromCallable($sleeper) : static function (float $s): void { usleep((int)($s * 1_000_000)); };
        $this->clock   = $clock ? \Closure::fromCallable($clock) : static fn(): float => microtime(true);
    }

    public static function fromConfig(?AIConfig $config = null): self
    {
        $config ??= AIConfig::load();
        try {
            $provider = ProviderFactory::make($config->provider());
        } catch (AIException) {
            $provider = new OpenAICompatibleProvider();                  // problems() reports the bad AI_PROVIDER at call time
        }
        $root  = defined('ICARS_ROOT') ? ICARS_ROOT : dirname(__DIR__, 2);
        $state = new AIState($root . '/storage/cache/ai-state.json');
        return new self(
            $config, $provider, new CurlHttpClient($config->caBundle()),
            new AIRequestLogger(null, $config->logEnabled(), $config->logRetentionDays()),
            new CircuitBreaker($state, $config->circuitThreshold(), $config->circuitCooldown()), $state
        );
    }

    /* =========================== public API =========================== */

    /**
     * Full analysis: category, priority, severity, department, confidence, reason and resolution steps.
     * @param array $complaint ['title','description','location','category'?]
     * @param array $options   ['complaint_id'?, 'user_id'?, 'similar'? => [['title','category','resolution'], ...]]
     */
    public function analyzeComplaint(array $complaint, AIContext $ctx, array $options = []): AIResult
    {
        return $this->run(AIResponseValidator::TASK_ANALYZE, $complaint, $ctx, ['similar' => $options['similar'] ?? []], [], $options);
    }

    public function classifyComplaint(array $complaint, AIContext $ctx, array $options = []): AIResult
    {
        return $this->run(AIResponseValidator::TASK_CLASSIFY, $complaint, $ctx, [], [], $options);
    }

    public function analyzePriority(array $complaint, AIContext $ctx, array $options = []): AIResult
    {
        return $this->run(AIResponseValidator::TASK_PRIORITY, $complaint, $ctx, [], [], $options);
    }

    /** @param array $staffCandidates [['id','job_title','department','open_load'], ...] the AI may only pick from these */
    public function recommendDepartment(array $complaint, AIContext $ctx, array $staffCandidates = [], array $options = []): AIResult
    {
        $ids = array_map(static fn($s) => (int)$s['id'], $staffCandidates);
        return $this->run(AIResponseValidator::TASK_DEPARTMENT, $complaint, $ctx, ['staff' => $staffCandidates], ['staff_candidate_ids' => $ids], $options);
    }

    /** @param array $similarResolved [['title','category','resolution'], ...] previously resolved complaints (FR-08 / FR-11) */
    public function recommendResolution(array $complaint, AIContext $ctx, array $similarResolved = [], array $options = []): AIResult
    {
        return $this->run(AIResponseValidator::TASK_RESOLUTION, $complaint, $ctx, ['similar' => $similarResolved], [], $options);
    }

    /** Minimal round trip used to verify configuration, credentials and connectivity. */
    public function ping(array $options = []): AIResult
    {
        return $this->run(AIResponseValidator::TASK_PING, [], new AIContext([], [], []), [], [], $options);
    }

    /** Non-secret status for the admin diagnostics page. */
    public function status(): array
    {
        return ['config' => $this->config->summary(), 'circuit' => $this->circuit->status(), 'quirks' => $this->state->read()['quirks'] ?? []];
    }

    /* =========================== internals =========================== */

    private function run(string $task, array $complaint, AIContext $ctx, array $extra, array $vopts, array $options): AIResult
    {
        $meta = ['task' => $task, 'provider' => $this->provider->name(), 'model' => $this->config->model(), 'attempts' => 0, 'latency_ms' => 0];
        try {
            if ($problems = $this->config->problems()) {
                throw new AIException(AIException::CONFIG, null, null, ['provider_message' => implode(' ', $problems)]);
            }
            if ($task === AIResponseValidator::TASK_PING) {
                [$system, $user] = AIPromptBuilder::ping();
            } else {
                $ctx->assertUsable();
                [$system, $user] = AIPromptBuilder::build($task, $complaint, $ctx, $extra);
            }
        } catch (AIException $e) {
            return $this->conclude(null, $e, $meta, $options, 0, 0, null, []);
        }
        return $this->execute($task, $system, $user, $ctx, $vopts, $options, $meta);
    }

    private function execute(string $task, string $system, string $user, AIContext $ctx, array $vopts, array $options, array $meta): AIResult
    {
        $cfg      = $this->config;
        if (function_exists('set_time_limit')) {                          // retries must not be killed by a low max_execution_time
            @set_time_limit((int)ceil($cfg->totalTimeout()) + 15);
        }
        $started  = ($this->clock)();
        $deadline = $started + $cfg->totalTimeout();
        $opts     = array_merge($this->provider->defaultOptions($cfg),
                                array_intersect_key($this->state->read()['quirks'] ?? [], ['json_mode' => 1, 'send_temperature' => 1, 'max_tokens_param' => 1]));
        $attempts = 0;
        $adjusted = 0;
        $repaired = false;
        $repair   = '';
        $log      = [];
        $httpStatus = null;
        $respChars = 0;
        $usage     = [null, null];
        $promptChars = strlen($system) + strlen($user);
        $lastText = null;

        while (true) {
            $t = ($this->clock)();
            try {
                $this->circuit->assertCallable();
                $remaining = $deadline - $t;
                if ($attempts > 0 && $remaining < 1.0) {
                    throw new AIException(AIException::TIMEOUT, 'The AI request exceeded its total time budget.');
                }
                $attempts++;

                $request  = $this->provider->buildRequest($cfg, $system, $user . $repair, $opts, max(1.0, min($cfg->timeout(), $remaining)));
                $response = $this->http->send($request);
                $httpStatus = $response->status;
                $respChars  = strlen($response->body);

                if ($response->status < 200 || $response->status >= 300) {
                    throw $this->provider->mapError($response->status, $response->headers, $response->body);
                }
                $reply = $this->provider->parseResponse($response->status, $response->headers, $response->body);
                $usage = [$reply->inputTokens, $reply->outputTokens];
                $lastText = $reply->text;

                if ($reply->finishReason === 'content_filter') {
                    throw new AIException(AIException::BLOCKED);
                }
                if ($reply->finishReason === 'length') {
                    throw new AIException(AIException::TRUNCATED);
                }
                $data = AIResponseValidator::validate($task, AIJsonParser::parseObject($reply->text), $ctx, $vopts);

                // ---- success ----
                $this->circuit->recordSuccess();
                if ($adjusted > 0) {                                           // remember what this provider needs
                    $learn = array_intersect_key($opts, ['json_mode' => 1, 'send_temperature' => 1, 'max_tokens_param' => 1]);
                    $this->state->update(static function (array $d) use ($learn): array { $d['quirks'] = $learn; return $d; });
                }
                $log[] = ['n' => $attempts, 'outcome' => 'ok', 'http' => $httpStatus, 'ms' => (int)round((($this->clock)() - $t) * 1000)];
                return $this->conclude($data, null, $meta, $options, $attempts, $started, $httpStatus, $log, $promptChars, $respChars, $usage, $lastText);
            } catch (AIException $e) {
                $log[] = ['n' => $attempts, 'outcome' => $e->errorCode, 'http' => $e->httpStatus, 'ms' => (int)round((($this->clock)() - $t) * 1000)];

                if ($e->isTransient()) {
                    $this->circuit->recordFailure($e->errorCode);
                    if ($this->circuit->status()['state'] === 'open') {         // this failure tripped the breaker: stop retrying
                        return $this->conclude(null, $e, $meta, $options, $attempts, $started, $httpStatus, $log, $promptChars, $respChars, $usage, $lastText);
                    }
                }

                // Optional parameter rejected by a compatible server: adjust and retry without using up an attempt.
                if ($e->errorCode === AIException::BAD_REQUEST && $adjusted < 3 && ($new = $this->provider->suggestAdjustment($e, $opts)) !== null) {
                    $opts = $new;
                    $adjusted++;
                    $attempts--;
                    continue;
                }

                $now      = ($this->clock)();
                $canRetry = $attempts < $cfg->maxAttempts();

                if ($e->isContentError()) {                                    // one repair attempt, never more
                    if (!$repaired && $canRetry && $deadline - $now > 3.0) {
                        $repaired = true;
                        $repair   = AIPromptBuilder::repairNote(match ($e->errorCode) {
                            AIException::SCHEMA    => AIResponseValidator::summarize($e->details['validation_errors'] ?? []),
                            AIException::TRUNCATED => 'it was cut off; be more concise.',
                            AIException::EMPTY     => 'it was empty.',
                            default                => 'it was not a valid JSON object.',
                        });
                        continue;
                    }
                } elseif ($e->isTransient() && $canRetry) {
                    $delay = ($e->errorCode === AIException::RATE && $e->retryAfter() !== null)
                        ? min(10.0, max(0.5, $e->retryAfter()))
                        : $this->backoff($attempts);
                    if ($now + $delay + 1.0 < $deadline) {
                        ($this->sleeper)($delay);
                        continue;
                    }
                }
                return $this->conclude(null, $e, $meta, $options, $attempts, $started, $httpStatus, $log, $promptChars, $respChars, $usage, $lastText);
            }
        }
    }

    /** Exponential backoff with jitter: ~0.5s, 1s, 2s, 4s ... capped at 8s. */
    private function backoff(int $attempt): float
    {
        return min(8.0, 0.5 * (2 ** ($attempt - 1))) * (mt_rand(75, 125) / 100);
    }

    private function conclude(?array $data, ?AIException $error, array $meta, array $options, int $attempts, float|int $started,
                              ?int $httpStatus, array $attemptLog, int $promptChars = 0, int $respChars = 0, array $usage = [null, null], ?string $text = null): AIResult
    {
        $latency = $started ? (int)round((($this->clock)() - $started) * 1000) : 0;
        $meta = array_merge($meta, ['attempts' => $attempts, 'latency_ms' => $latency, 'input_tokens' => $usage[0] ?? null, 'output_tokens' => $usage[1] ?? null]);

        $payloads = $this->config->logPayloads();
        $meta['log_id'] = $this->logger->log([
            'task' => $meta['task'], 'provider' => $meta['provider'], 'model' => $meta['model'],
            'status' => $error ? 'error' : 'success', 'error_code' => $error?->errorCode,
            'http_status' => $error?->httpStatus ?? $httpStatus, 'attempts' => $attempts, 'latency_ms' => $latency,
            'prompt_chars' => $promptChars, 'response_chars' => $respChars,
            'input_tokens' => $usage[0] ?? null, 'output_tokens' => $usage[1] ?? null,
            'complaint_id' => isset($options['complaint_id']) ? (int)$options['complaint_id'] : null,
            'user_id' => isset($options['user_id']) ? (int)$options['user_id'] : null,
            'error_detail' => $error ? trim($error->errorCode . ': ' . ($error->details['provider_message'] ?? implode(' ', (array)($error->details['validation_errors'] ?? [])))) : null,
            'attempt_log' => $attemptLog,
            'request_excerpt' => null,
            'response_excerpt' => $payloads ? $text : null,
        ]);
        return $error ? AIResult::fail($error, $meta) : AIResult::ok($data ?? [], $meta);
    }
}
