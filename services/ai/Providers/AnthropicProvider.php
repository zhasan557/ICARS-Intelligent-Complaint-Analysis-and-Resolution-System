<?php
declare(strict_types=1);

namespace Icars\AI\Providers;

use Icars\AI\AIConfig;
use Icars\AI\AIException;
use Icars\AI\HttpRequest;

/** Anthropic "Messages" API. AI_API_URL = https://api.anthropic.com/v1/messages */
final class AnthropicProvider extends AbstractProvider
{
    public function name(): string
    {
        return 'anthropic';
    }

    public function defaultOptions(AIConfig $c): array
    {
        return ['json_mode' => false, 'send_temperature' => $c->sendTemperature(), 'max_tokens_param' => 'max_tokens'];
    }

    public function buildRequest(AIConfig $c, string $system, string $user, array $opts, float $timeout): HttpRequest
    {
        $payload = [
            'model'      => $c->model(),
            'max_tokens' => $c->maxOutputTokens(),
            'system'     => $system,
            'messages'   => [['role' => 'user', 'content' => $user]],
        ];
        if ($opts['send_temperature']) {
            $payload['temperature'] = $c->temperature();
        }
        return new HttpRequest('POST', $c->url(), [
            'x-api-key'         => $c->apiKey(),
            'anthropic-version' => $c->anthropicVersion(),
            'Content-Type'      => 'application/json',
            'Accept'            => 'application/json',
            'User-Agent'        => 'ICARS/1.0',
        ], json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), $timeout, $c->connectTimeout());
    }

    public function parseResponse(int $status, array $headers, string $body): ProviderReply
    {
        $data = $this->decodeEnvelope($body);
        if (($data['type'] ?? '') === 'error') {                  // an error object delivered with HTTP 200
            throw $this->mapError(500, $headers, $body);
        }
        if (!isset($data['content']) || !is_array($data['content'])) {
            throw new AIException(AIException::UNEXPECTED, null, $status, ['provider_message' => 'Response has no content blocks']);
        }
        $finish = match ($data['stop_reason'] ?? null) {
            'end_turn', 'stop_sequence', null => 'stop', 'max_tokens' => 'length', 'refusal' => 'content_filter', default => 'other',
        };
        return new ProviderReply(
            $this->joinTextBlocks($data['content']),
            $finish,
            isset($data['usage']['input_tokens']) ? (int)$data['usage']['input_tokens'] : null,
            isset($data['usage']['output_tokens']) ? (int)$data['usage']['output_tokens'] : null
        );
    }

    public function suggestAdjustment(AIException $error, array $opts): ?array
    {
        $m = strtolower((string)($error->details['provider_message'] ?? ''));
        if ($opts['send_temperature'] && str_contains($m, 'temperature')) {
            return ['send_temperature' => false] + $opts;
        }
        return null;
    }
}
