<?php
declare(strict_types=1);

namespace Icars\AI;

/**
 * STRICT validation of the AI's JSON before anything may be stored or acted on.
 *  - required keys must exist with the right TYPE (no silent coercion: "0.9" or 94 are rejected)
 *  - category / department / priority / severity must be one of the application's own values
 *  - text is sanitised (control characters removed) and length-limited
 *  - unknown extra keys are dropped; the output contains ONLY the known, validated fields
 * On any problem an AIException(SCHEMA) is thrown and the caller stores nothing.
 */
final class AIResponseValidator
{
    public const TASK_ANALYZE    = 'analyze_complaint';
    public const TASK_CLASSIFY   = 'classify_complaint';
    public const TASK_PRIORITY   = 'analyze_priority';
    public const TASK_DEPARTMENT = 'recommend_department';
    public const TASK_RESOLUTION = 'recommend_resolution';
    public const TASK_PING       = 'ping';

    private const REASON_MIN = 5;
    private const REASON_MAX = 600;
    private const STEP_MIN   = 3;
    private const STEP_MAX   = 300;
    private const STEPS_MIN  = 1;
    private const STEPS_MAX  = 8;

    /** @param array $opts ['staff_candidate_ids' => int[]] for recommend_department */
    public static function validate(string $task, array $data, AIContext $ctx, array $opts = []): array
    {
        $errors = [];
        $out    = [];

        switch ($task) {
            case self::TASK_PING:
                if (($data['status'] ?? null) !== 'ok') {
                    $errors[] = 'status must be "ok".';
                }
                $out = ['status' => 'ok'];
                break;

            case self::TASK_ANALYZE:
                self::category($data, $ctx, $out, $errors);
                self::level($data, 'priority', $ctx, $out, $errors);
                self::level($data, 'severity', $ctx, $out, $errors);
                self::department($data, $ctx, $out, $errors);
                self::confidence($data, $out, $errors);
                self::reason($data, $out, $errors);
                self::steps($data, $out, $errors);
                break;

            case self::TASK_CLASSIFY:
                self::category($data, $ctx, $out, $errors);
                self::confidence($data, $out, $errors);
                self::reason($data, $out, $errors);
                break;

            case self::TASK_PRIORITY:
                self::level($data, 'priority', $ctx, $out, $errors);
                self::level($data, 'severity', $ctx, $out, $errors);
                self::confidence($data, $out, $errors);
                self::reason($data, $out, $errors);
                break;

            case self::TASK_DEPARTMENT:
                self::department($data, $ctx, $out, $errors);
                self::staff($data, (array)($opts['staff_candidate_ids'] ?? []), $out, $errors);
                self::confidence($data, $out, $errors);
                self::reason($data, $out, $errors);
                break;

            case self::TASK_RESOLUTION:
                self::steps($data, $out, $errors);
                self::confidence($data, $out, $errors);
                self::reason($data, $out, $errors);
                break;

            default:
                throw new \InvalidArgumentException('Unknown AI task: ' . $task);
        }

        if ($errors) {
            throw new AIException(AIException::SCHEMA, null, null, ['validation_errors' => $errors]);
        }
        return $out;
    }

    /** One-line, safe description of the problems (used to ask the model to repair its answer). */
    public static function summarize(array $errors): string
    {
        return AIRedactor::excerpt(implode(' ', array_map('strval', $errors)), 300);
    }

    /* ---------- field validators ---------- */

    private static function category(array $d, AIContext $ctx, array &$out, array &$errors): void
    {
        $v = self::text($d, 'category', 1, 100, $errors);
        if ($v === null) { return; }
        $entry = $ctx->findCategory($v);
        if (!$entry) { $errors[] = 'category "' . AIRedactor::excerpt($v, 40) . '" is not an allowed value.'; return; }
        $out['category'] = $entry['name'];
        $out['category_id'] = (int)$entry['id'];
    }

    private static function level(array $d, string $key, AIContext $ctx, array &$out, array &$errors): void
    {
        $v = self::text($d, $key, 1, 30, $errors);
        if ($v === null) { return; }
        $entry = $ctx->findLevel($v);
        if (!$entry) { $errors[] = $key . ' "' . AIRedactor::excerpt($v, 40) . '" is not an allowed value.'; return; }
        $out[$key] = $entry['name'];
        $out[$key . '_id'] = (int)$entry['id'];
    }

    private static function department(array $d, AIContext $ctx, array &$out, array &$errors): void
    {
        $v = self::text($d, 'department', 1, 100, $errors);
        if ($v === null) { return; }
        $entry = $ctx->findDepartment($v);
        if (!$entry) { $errors[] = 'department "' . AIRedactor::excerpt($v, 40) . '" is not an allowed value.'; return; }
        $out['department'] = $entry['name'];
        $out['department_id'] = (int)$entry['id'];
    }

    /** staff_id is optional: absent or null means "no suggestion"; otherwise it must be one of the supplied candidates. */
    private static function staff(array $d, array $candidateIds, array &$out, array &$errors): void
    {
        $v = $d['staff_id'] ?? null;
        if ($v === null) { $out['staff_id'] = null; return; }
        if (!is_int($v) || !in_array($v, array_map('intval', $candidateIds), true)) {
            $errors[] = 'staff_id must be null or one of the supplied candidate ids.';
            return;
        }
        $out['staff_id'] = $v;
    }

    private static function confidence(array $d, array &$out, array &$errors): void
    {
        $v = $d['confidence'] ?? null;
        if (!(is_int($v) || is_float($v)) || !is_finite((float)$v) || $v < 0 || $v > 1) {
            $errors[] = 'confidence must be a number between 0 and 1.';
            return;
        }
        $out['confidence'] = round((float)$v, 3);
    }

    private static function reason(array $d, array &$out, array &$errors): void
    {
        $v = self::text($d, 'reason', self::REASON_MIN, 2000, $errors);
        if ($v === null) { return; }
        $out['reason'] = mb_strlen($v) > self::REASON_MAX ? mb_substr($v, 0, self::REASON_MAX - 1) . '…' : $v;
    }

    private static function steps(array $d, array &$out, array &$errors): void
    {
        $v = $d['recommended_resolution'] ?? null;
        if (!is_array($v) || !array_is_list($v)) {
            $errors[] = 'recommended_resolution must be a list of strings.';
            return;
        }
        $steps = [];
        $seen  = [];
        foreach ($v as $i => $step) {
            if (!is_string($step)) { $errors[] = 'recommended_resolution[' . $i . '] must be a string.'; continue; }
            $s = self::clean($step);
            if (mb_strlen($s) < self::STEP_MIN || mb_strlen($s) > 1000) { $errors[] = 'recommended_resolution[' . $i . '] has an invalid length.'; continue; }
            $s = mb_strlen($s) > self::STEP_MAX ? mb_substr($s, 0, self::STEP_MAX - 1) . '…' : $s;
            if (isset($seen[mb_strtolower($s)])) { continue; }          // drop exact duplicates
            $seen[mb_strtolower($s)] = true;
            $steps[] = $s;
        }
        if (count($steps) < self::STEPS_MIN || count($steps) > self::STEPS_MAX) {
            $errors[] = 'recommended_resolution must contain ' . self::STEPS_MIN . ' to ' . self::STEPS_MAX . ' steps.';
            return;
        }
        $out['recommended_resolution'] = $steps;
    }

    /** Required string field; returns the cleaned value or null (after recording an error). */
    private static function text(array $d, string $key, int $min, int $max, array &$errors): ?string
    {
        $v = $d[$key] ?? null;
        if (!is_string($v)) { $errors[] = $key . ' is required and must be a string.'; return null; }
        $v = self::clean($v);
        $len = mb_strlen($v);
        if ($len < $min || $len > $max) { $errors[] = $key . ' has an invalid length.'; return null; }
        return $v;
    }

    /** Remove control characters, collapse whitespace. HTML is NOT stripped here: it is escaped on output (e()). */
    private static function clean(string $s): string
    {
        if (!mb_check_encoding($s, 'UTF-8')) {
            return '';
        }
        $s = preg_replace('/[\x00-\x1F\x7F]+/', ' ', $s) ?? '';
        return trim(preg_replace('/\s+/u', ' ', $s) ?? '');
    }
}
