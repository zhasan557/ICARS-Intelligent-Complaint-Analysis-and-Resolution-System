<?php
declare(strict_types=1);

namespace Icars\AI;

/**
 * One row per AI call in ai_request_logs: task, provider, model, outcome, error code, attempts, latency, sizes,
 * token usage. Prompts/answers are NOT stored unless ai.log_payloads is enabled (they may hold personal data),
 * and everything written passes through AIRedactor. The API key and request headers are never logged.
 * A logging failure must never break an AI call: it falls back to the application log file.
 */
final class AIRequestLogger
{
    private ?\Closure $writer;

    public function __construct(?callable $writer = null, private bool $enabled = true, private int $retentionDays = 90)
    {
        $this->writer = $writer ? \Closure::fromCallable($writer) : null;
    }

    /** @return int|null log row id (null when disabled or not persisted) */
    public function log(array $row): ?int
    {
        if (!$this->enabled) {
            return null;
        }
        $row['error_detail']      = isset($row['error_detail']) ? AIRedactor::excerpt((string)$row['error_detail'], 500) : null;
        $row['request_excerpt']   = isset($row['request_excerpt']) ? AIRedactor::excerpt((string)$row['request_excerpt'], 2000) : null;
        $row['response_excerpt']  = isset($row['response_excerpt']) ? AIRedactor::excerpt((string)$row['response_excerpt'], 2000) : null;

        if ($row['status'] === 'error' && function_exists('log_message')) {
            \log_message('warning', 'AI request failed', [
                'task' => $row['task'], 'code' => $row['error_code'], 'http' => $row['http_status'],
                'attempts' => $row['attempts'], 'ms' => $row['latency_ms'],
            ]);
        }
        try {
            return $this->writer ? ($this->writer)($row) : $this->writeToDatabase($row);
        } catch (\Throwable $e) {
            if (function_exists('log_message')) {
                \log_message('error', 'AI log write failed: ' . AIRedactor::excerpt($e->getMessage(), 200));
            }
            return null;
        }
    }

    private function writeToDatabase(array $r): int
    {
        \db_exec(
            'INSERT INTO ai_request_logs (task, provider, model, status, error_code, http_status, attempts, latency_ms, prompt_chars,
                                          response_chars, input_tokens, output_tokens, complaint_id, user_id, error_detail, attempt_log,
                                          request_excerpt, response_excerpt)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$r['task'], $r['provider'], mb_substr((string)$r['model'], 0, 100), $r['status'], $r['error_code'], $r['http_status'],
             $r['attempts'], $r['latency_ms'], $r['prompt_chars'], $r['response_chars'], $r['input_tokens'], $r['output_tokens'],
             $r['complaint_id'], $r['user_id'], $r['error_detail'], json_encode($r['attempt_log'] ?? [], JSON_UNESCAPED_UNICODE),
             $r['request_excerpt'], $r['response_excerpt']]
        );
        $id = \db_last_id();
        if (random_int(1, 100) === 1) {                                    // housekeeping
            \db_exec('DELETE FROM ai_request_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)', [$this->retentionDays]);
        }
        return $id;
    }
}
