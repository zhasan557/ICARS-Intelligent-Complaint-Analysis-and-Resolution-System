<?php
declare(strict_types=1);

namespace Icars\AI;

/**
 * Turns the model's text into a PHP array. Models sometimes wrap JSON in code fences or add a sentence
 * before/after it, so we try (1) the text as-is, (2) a fenced block, (3) the first balanced {...} object.
 * Anything that is not a JSON OBJECT is rejected.
 */
final class AIJsonParser
{
    private const MAX_BYTES = 100_000;

    /** @throws AIException EMPTY | INVALID_JSON */
    public static function parseObject(string $text): array
    {
        $text = trim(preg_replace('/^\xEF\xBB\xBF/', '', $text) ?? $text);
        if ($text === '') {
            throw new AIException(AIException::EMPTY);
        }
        if (strlen($text) > self::MAX_BYTES) {
            throw new AIException(AIException::INVALID_JSON, null, null, ['validation_errors' => ['Answer is too long.']]);
        }

        $candidates = [$text];
        if (preg_match('/```(?:json|JSON)?\s*(.*?)```/s', $text, $m)) {
            $candidates[] = trim($m[1]);
        }
        if (($obj = self::firstBalancedObject($text)) !== null) {
            $candidates[] = $obj;
        }

        foreach (array_unique($candidates) as $candidate) {
            try {
                $data = json_decode($candidate, true, 8, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                continue;
            }
            if (is_array($data) && !array_is_list($data) || $data === []) {
                if ($data === []) {
                    break;                                       // "{}" or "[]": nothing usable
                }
                return $data;
            }
        }
        throw new AIException(AIException::INVALID_JSON, null, null, ['validation_errors' => ['No valid JSON object found in the answer.']]);
    }

    /** First balanced {...} substring, string- and escape-aware. */
    private static function firstBalancedObject(string $s): ?string
    {
        $start = strpos($s, '{');
        if ($start === false) {
            return null;
        }
        $depth = 0;
        $inStr = false;
        $esc   = false;
        for ($i = $start, $n = strlen($s); $i < $n; $i++) {
            $c = $s[$i];
            if ($inStr) {
                if ($esc) { $esc = false; }
                elseif ($c === '\\') { $esc = true; }
                elseif ($c === '"') { $inStr = false; }
                continue;
            }
            if ($c === '"') { $inStr = true; }
            elseif ($c === '{') { $depth++; }
            elseif ($c === '}' && --$depth === 0) {
                return substr($s, $start, $i - $start + 1);
            }
        }
        return null;                                             // unbalanced: truncated output
    }
}
