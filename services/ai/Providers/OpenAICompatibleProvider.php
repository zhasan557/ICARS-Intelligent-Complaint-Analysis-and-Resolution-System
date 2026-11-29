<?php
declare(strict_types=1);

namespace Icars\AI\Providers;

use Icars\AI\AIConfig;
use Icars\AI\AIException;
use Icars\AI\HttpRequest;

/**
 * "Chat Completions" wire format used by OpenAI and most other providers / gateways
 * (Groq, OpenRouter, Together, Mistral, DeepSeek, Gemini's OpenAI endpoint, Ollama, LM Studio, ...).
 * AI_API_URL must be the full endpoint, e.g. https://api.openai.com/v1/chat/completions
 */
final class OpenAICompatibleProvider extends AbstractProvider
{
    public function name(): string
    {
        return 'openai_compatible';
    }

    public function defaultOptions(AIConfig $c): array
    {
        return ['json_mode' => $c->jsonMode(), 'send_temperature' => $c->sendTemperature(), 'max_tokens_param' => $c->maxTokensParam()];
    }

    public function buildRequest(AIConfig $c, string $system, string $user, array $opts, float $timeout): HttpRequest
    {
        $payload = [
            'model'    => $c->model(),
            'messages' => [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $user]],
        ];
        if ($opts['send_temperature']) {
            $payload['temperature'] = $c->temperature();
        }
        $payload[$opts['max_tokens_param']] = $c->maxOutputTokens();
        if ($opts['json_mode']) {
            $payload['response_format'] = ['type' => 'json_object'];
        }
        return new HttpRequest('POST', $c->url(), [
            'Authorization' => 'Bearer ' . $c->apiKey(),
            'Content-Type'  => 'application/json',
            'Accept'        => 'application/json',
            'User-Agent'    => 'ICARS/1.0',
        ], json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), $timeout, $c->connectTimeout());
    }

    public function parseResponse(int $status, array $headers, string $body): ProviderReply
    {
        $data   = $this->decodeEnvelope($body);
        $choice = $data['choices'][0] ?? null;
        if (!is_array($choice) || !isset($choice['message']) || !is_array($choice['message'])) {
            throw new AIException(AIException::UNEXPECTED, null, $status, ['provider_message' => 'Response has no choices[0].message']);
        }
        $message = $choice['message'];
        if (!empty($message['refusal'])) {
            throw new AIException(AIException::BLOCKED);
        }
        $finish = match ($choice['finish_reason'] ?? null) {
            'stop', null => 'stop', 'length' => 'length', 'content_filter' => 'content_filter', default => 'other',
        };
        return new ProviderReply(
            $this->joinTextBlocks($message['content'] ?? ''),
            $finish,
            isset($data['usage']['prompt_tokens']) ? (int)$data['usage']['prompt_tokens'] : null,
            isset($data['usage']['completion_tokens']) ? (int)$data['usage']['completion_tokens'] : null
        );
    }

    public function suggestAdjustment(AIException $error, array $opts): ?array
    {
        $m = strtolower((string)($error->details['provider_message'] ?? ''));
        if ($m === '') {
            return null;
        }
        if ($opts['json_mode'] && preg_match('/response_format|json_object|json mode|json_schema/', $m)) {
            return ['json_mode' => false] + $opts;
        }
        $current = $opts['max_tokens_param'];
        $other   = $current === 'max_tokens' ? 'max_completion_tokens' : 'max_tokens';
        if (str_contains($m, $current) && (str_contains($m, $other) || preg_match('/unsupported|unknown|unrecognized|not supported/', $m))) {
            return ['max_tokens_param' => $other] + $opts;
        }
        if ($opts['send_temperature'] && str_contains($m, 'temperature')) {
            return ['send_temperature' => false] + $opts;
        }
        return null;
    }
}
