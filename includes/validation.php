<?php
declare(strict_types=1);

/** Thrown by service functions; carries field => message errors and the HTTP status API endpoints should return (default 422). */
class ValidationException extends RuntimeException
{
    public function __construct(public array $errors, string $message = 'Please correct the highlighted fields.', public int $httpStatus = 422)
    {
        parent::__construct($message);
    }
}

/**
 * Server-side validation.
 * Rules (pipe separated): required | email | min:N | max:N | max_bytes:N | numeric | in:a,b,c | same:field | password | name | phone
 * Returns [field => first error message]; empty array means valid.
 */
function validate(array $data, array $rules): array
{
    $errors = [];
    foreach ($rules as $field => $ruleString) {
        $label = ucfirst(str_replace('_', ' ', $field));
        $value = $data[$field] ?? '';
        $value = is_string($value) ? $value : '';
        $isEmpty = trim($value) === '';

        foreach (explode('|', $ruleString) as $rule) {
            [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
            if ($name === 'required') {
                if ($isEmpty) { $errors[$field] = "$label is required."; break; }
                continue;
            }
            if ($isEmpty) { continue; }           // other rules only apply to non-empty values

            $msg = match ($name) {
                'email'    => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : "$label must be a valid email address.",
                'min'      => mb_strlen($value) >= (int)$arg ? null : "$label must be at least $arg characters.",
                'max'      => mb_strlen($value) <= (int)$arg ? null : "$label must not exceed $arg characters.",
                'numeric'  => is_numeric($value) ? null : "$label must be a number.",
                'in'       => in_array($value, explode(',', (string)$arg), true) ? null : "$label has an invalid value.",
                'same'     => $value === (string)($data[$arg] ?? '') ? null : 'The two ' . str_replace('_', ' ', (string)$arg) . ' entries do not match.',
                'max_bytes'=> strlen($value) <= (int)$arg ? null : "$label is too long.",
                'name'     => preg_match("/^[\\p{L}\\p{M}\\s.'-]+$/u", $value) ? null : "$label may contain only letters, spaces, . ' and -.",
                'phone'    => preg_match('/^\\+?[0-9\\s\\-]{7,20}$/', $value) ? null : "$label must be a valid phone number (7-20 digits).",
                'password' => validate_password($value),
                default    => null,
            };
            if ($msg !== null) { $errors[$field] = $msg; break; }
        }
    }
    return $errors;
}

/** Password policy: min length from config, at least one letter and one digit. */
function validate_password(string $password): ?string
{
    $min = (int)config('security.password_min_length', 8);
    if (mb_strlen($password) < $min) {
        return "Password must be at least $min characters.";
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        return 'Password must contain at least one letter and one number.';
    }
    return null;
}
