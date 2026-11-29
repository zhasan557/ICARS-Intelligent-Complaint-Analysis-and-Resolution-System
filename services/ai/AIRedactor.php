<?php
declare(strict_types=1);

namespace Icars\AI;

/**
 * Removes secrets from any text before it is logged or shown. Provider error messages sometimes echo
 * (parts of) the API key, so EVERYTHING that originates from the provider passes through here.
 */
final class AIRedactor
{
    /** @var array<string,bool> */
    private static array $secrets = [];

    public static function register(string $secret): void
    {
        if (strlen($secret) >= 6) {
            self::$secrets[$secret] = true;
        }
    }

    public static function scrub(string $text): string
    {
        foreach (array_keys(self::$secrets) as $secret) {
            $text = str_replace($secret, '[REDACTED]', $text);
        }
        $rules = [
            '/\b(Bearer|Basic)\s+[A-Za-z0-9._~+\/=\-]{8,}/i'                       => '$1 [REDACTED]',
            '/([?&](?:key|api_?key|token|access_token)=)[^&\s"\']+/i'              => '$1[REDACTED]',
            '/\b(?:sk|pk|rk|gsk|xai|AIza)[-_A-Za-z0-9*.]{8,}/'                      => '[REDACTED]',      // known key prefixes
            '/\b[A-Za-z0-9_\-]{3,}\*{3,}[A-Za-z0-9_\-]*/'                          => '[REDACTED]',      // masked echoes: sk-abc***1234
            '/\b(?=[A-Za-z0-9_\-]*\d)(?=[A-Za-z0-9_\-]*[A-Za-z])[A-Za-z0-9_\-]{28,}\b/' => '[REDACTED]',  // any long token-like string
        ];
        foreach ($rules as $pattern => $replacement) {
            $text = preg_replace($pattern, $replacement, $text) ?? $text;
        }
        return $text;
    }

    /** Scrubbed, single-line, length-limited excerpt that is safe for logs and diagnostics. */
    public static function excerpt(string $text, int $max = 300): string
    {
        $text = preg_replace('/[\x00-\x1F\x7F]+/', ' ', $text) ?? '';
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? '');
        $text = self::scrub($text);
        return mb_strlen($text) > $max ? mb_substr($text, 0, $max - 1) . '…' : $text;
    }
}
