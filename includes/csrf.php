<?php
declare(strict_types=1);

function csrf_token(): string
{
    return $_SESSION['_csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_rotate(): void
{
    $_SESSION['_csrf'] = bin2hex(random_bytes(32));
}

/** Hidden input for HTML forms. */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** Accepts token from POST field "_csrf" or header "X-CSRF-Token" (used by fetch). */
function csrf_verify(): bool
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($sent) && $sent !== '' && hash_equals(csrf_token(), $sent);
}

function csrf_require(): void
{
    if (!csrf_verify()) {
        log_message('warning', 'CSRF validation failed', ['ip' => client_ip(), 'uri' => $_SERVER['REQUEST_URI'] ?? '']);
        abort(403, 'Invalid or expired security token. Please refresh the page and try again.');
    }
}

/**
 * One-time form tokens (double-submit / replay protection for create actions).
 * Several tokens may be pending at once so multiple open tabs keep working.
 */
function form_token_issue(string $form): string
{
    $token = bin2hex(random_bytes(16));
    $pending = $_SESSION['_form_tokens'][$form] ?? [];
    $pending[$token] = time();
    $_SESSION['_form_tokens'][$form] = array_slice($pending, -10, null, true);   // keep the newest 10
    return $token;
}

/** Returns true once per issued token, then invalidates it. */
function form_token_consume(string $form, string $token): bool
{
    if ($token === '' || !isset($_SESSION['_form_tokens'][$form][$token])) {
        return false;
    }
    $age = time() - $_SESSION['_form_tokens'][$form][$token];
    unset($_SESSION['_form_tokens'][$form][$token]);
    return $age < 7200;                                  // tokens expire after 2 hours
}
