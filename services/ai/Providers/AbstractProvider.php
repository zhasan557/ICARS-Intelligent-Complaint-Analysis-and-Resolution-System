<?php
declare(strict_types=1);

namespace Icars\AI\Providers;

use Icars\AI\AIException;
use Icars\AI\AIRedactor;

abstract class AbstractProvider implements ProviderInterface
{
    public function mapError(int $status, array $headers, string $body): AIException
    {
        $message = $this->errorMessage($body);
        $details = ['http_status' => $status, 'provider_message' => AIRedactor::excerpt($message, 300)];
        $retryAfter = $this->retryAfter($headers['retry-after'] ?? null);
        if ($retryAfter !== null) {
            $details['retry_after'] = $retryAfter;
        }

        if ($status === 429) {
            // "insufficient_quota" / billing problems are NOT transient: retrying cannot help.
            if (preg_match('/quota|billing|credit|payment|insufficient|exceeded your current/i', $message)) {
                $details['quota'] = true;
            }
            return new AIException(AIException::RATE, null, $status, $details);
        }
        return match (true) {
            $status === 401 || $status === 403               => new AIException(AIException::AUTH, null, $status, $details),
            $status === 408 || $status === 504 || $status >= 500 => new AIException(AIException::SERVER, null, $status, $details),
            in_array($status, [400, 404, 405, 413, 415, 422], true) => new AIException(AIException::BAD_REQUEST, null, $status, $details),
            default                                          => new AIException(AIException::UNEXPECTED, null, $status, $details),
        };
    }

    /** Both supported wire formats put the message in {"error": {"message": "..."}} (or a plain string). */
    protected function errorMessage(string $body): string
    {
        $data = json_decode($body, true);
        if (is_array($data)) {
            $err = $data['error'] ?? $data['message'] ?? null;
            if (is_array($err)) {
                return (string)($err['message'] ?? $err['type'] ?? '');
            }
            if (is_string($err)) {
                return $err;
            }
        }
        return strip_tags(mb_substr($body, 0, 300));             // e.g. an HTML gateway error page
    }

    protected function retryAfter(?string $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            return min(3600.0, max(0.0, (float)$value));
        }
        $ts = strtotime($value);                                  // HTTP-date form
        return $ts === false ? null : min(3600.0, max(0.0, (float)($ts - time())));
    }

    protected function decodeEnvelope(string $body): array
    {
        $data = json_decode($body, true);
        if (!is_array($data)) {
            throw new AIException(AIException::UNEXPECTED, null, null, ['provider_message' => AIRedactor::excerpt($body, 160)]);
        }
        return $data;
    }

    /** Join text parts when a provider returns content as a list of blocks. */
    protected function joinTextBlocks(mixed $content): string
    {
        if (is_string($content)) {
            return $content;
        }
        if (!is_array($content)) {
            return '';
        }
        $out = '';
        foreach ($content as $block) {
            if (is_string($block)) {
                $out .= $block;
            } elseif (is_array($block) && ($block['type'] ?? 'text') === 'text' && is_string($block['text'] ?? null)) {
                $out .= $block['text'];
            }
        }
        return $out;
    }
}
