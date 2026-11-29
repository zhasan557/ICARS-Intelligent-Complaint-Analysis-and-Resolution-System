<?php
declare(strict_types=1);

namespace Icars\AI;

/**
 * AI settings. Sources, highest priority first:
 *   1. environment variables  AI_API_URL, AI_API_KEY, AI_MODEL, AI_PROVIDER   (optional)
 *   2. config/config.php  ->  'ai' => [...]
 * The API key is only ever handed to the provider adapter; it is hidden from var_dump/json/summary output.
 */
final class AIConfig
{
    private const PLACEHOLDER = '/^(your|put|paste|replace|change|insert|xxx|<)|(your[-_ ]?(api[-_ ]?)?key|api[-_ ]key[-_ ]here|changeme)/i';

    private const DEFAULTS = [
        'provider' => 'groq', 'api_url' => '', 'api_key' => '', 'model' => '',
        'timeout' => 30, 'connect_timeout' => 5, 'total_timeout' => 60, 'max_attempts' => 3,
        'temperature' => 0.2, 'send_temperature' => true, 'max_output_tokens' => 800, 'max_tokens_param' => 'max_tokens',
        'json_mode' => true, 'anthropic_version' => '2023-06-01', 'ca_bundle' => '',
        'circuit_threshold' => 5, 'circuit_cooldown' => 30,
        'log_enabled' => true, 'log_payloads' => false, 'log_retention_days' => 90,
    ];

    private array $v;

    public function __construct(array $values)
    {
        $this->v = array_merge(self::DEFAULTS, $values);
        $this->v['api_key'] = trim((string)$this->v['api_key']);
        AIRedactor::register($this->v['api_key']);
    }

    public static function load(): self
    {
        $values = function_exists('config') ? (array)\config('ai', []) : [];
        foreach (['AI_API_URL' => 'api_url', 'AI_API_KEY' => 'api_key', 'AI_MODEL' => 'model', 'AI_PROVIDER' => 'provider'] as $env => $key) {
            $val = getenv($env);
            if ($val !== false && trim($val) !== '') {
                $values[$key] = trim($val);
            }
        }
        return new self($values);
    }

    public function provider(): string        { return strtolower(trim((string)$this->v['provider'])); }
    public function url(): string             { return trim((string)$this->v['api_url']); }
    public function apiKey(): string          { return $this->v['api_key']; }
    public function model(): string           { return trim((string)$this->v['model']); }
    public function timeout(): float          { return max(1.0, (float)$this->v['timeout']); }
    public function connectTimeout(): float   { return max(1.0, (float)$this->v['connect_timeout']); }
    public function totalTimeout(): float     { return max($this->timeout(), (float)$this->v['total_timeout']); }
    public function maxAttempts(): int        { return max(1, min(5, (int)$this->v['max_attempts'])); }
    public function temperature(): float      { return (float)$this->v['temperature']; }
    public function sendTemperature(): bool   { return (bool)$this->v['send_temperature']; }
    public function maxOutputTokens(): int    { return max(64, (int)$this->v['max_output_tokens']); }
    public function maxTokensParam(): string  { return $this->v['max_tokens_param'] === 'max_completion_tokens' ? 'max_completion_tokens' : 'max_tokens'; }
    public function jsonMode(): bool          { return (bool)$this->v['json_mode']; }
    public function anthropicVersion(): string { return (string)$this->v['anthropic_version']; }
    public function caBundle(): string        { return trim((string)$this->v['ca_bundle']); }
    public function circuitThreshold(): int   { return max(1, (int)$this->v['circuit_threshold']); }
    public function circuitCooldown(): int    { return max(1, (int)$this->v['circuit_cooldown']); }
    public function logEnabled(): bool        { return (bool)$this->v['log_enabled']; }
    public function logPayloads(): bool       { return (bool)$this->v['log_payloads']; }
    public function logRetentionDays(): int   { return max(1, (int)$this->v['log_retention_days']); }

    /** @return string[] human-readable configuration problems (empty = usable) */
    public function problems(): array
    {
        $p = [];
        $url = $this->url();
        if ($url === '') {
            $p[] = 'AI_API_URL is empty.';
        } else {
            $parts = parse_url($url);
            $host  = strtolower((string)($parts['host'] ?? ''));
            $local = in_array($host, ['localhost', '127.0.0.1', '::1', '[::1]'], true);
            if ($host === '' || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)) {
                $p[] = 'AI_API_URL is not a valid http(s) URL.';
            } elseif (($parts['scheme'] ?? '') === 'http' && !$local) {
                $p[] = 'AI_API_URL must use https:// (plain http is only allowed for localhost).';
            }
        }
        $key = $this->apiKey();
        if ($key === '') {
            $p[] = 'AI_API_KEY is empty.';
        } elseif (preg_match(self::PLACEHOLDER, $key)) {
            $p[] = 'AI_API_KEY still contains the placeholder text. Paste your real key.';
        } elseif (preg_match('/\s/', $key)) {
            $p[] = 'AI_API_KEY contains spaces or line breaks (copy/paste error).';
        }
        if ($this->model() === '') {
            $p[] = 'AI_MODEL is empty.';
        } elseif (preg_match('/^(your|put|paste|replace|change|insert)[-_ ]|model[-_ ]name$/i', $this->model())) {
            $p[] = 'AI_MODEL still contains the placeholder text. Enter the exact model id from your provider.';
        }
        if (!in_array($this->provider(), ['groq', 'openai_compatible', 'openai', 'anthropic'], true)) {
            $p[] = 'AI_PROVIDER must be "groq", "openai_compatible" or "anthropic".';
        }
        return $p;
    }

    public function isConfigured(): bool
    {
        return $this->problems() === [];
    }

    /** Safe description for diagnostics: never includes the key and strips query strings / credentials from the URL. */
    public function summary(): array
    {
        $parts = parse_url($this->url()) ?: [];
        $endpoint = ($parts['scheme'] ?? '?') . '://' . ($parts['host'] ?? '?') . (isset($parts['port']) ? ':' . $parts['port'] : '') . ($parts['path'] ?? '');
        return [
            'provider' => $this->provider(), 'model' => $this->model(), 'endpoint' => $endpoint,
            'api_key_configured' => $this->apiKey() !== '' && !preg_match(self::PLACEHOLDER, $this->apiKey()),
            'timeout' => $this->timeout(), 'total_timeout' => $this->totalTimeout(), 'max_attempts' => $this->maxAttempts(),
            'json_mode' => $this->jsonMode(), 'log_payloads' => $this->logPayloads(), 'problems' => $this->problems(),
        ];
    }

    public function __debugInfo(): array
    {
        return $this->summary();
    }
}
