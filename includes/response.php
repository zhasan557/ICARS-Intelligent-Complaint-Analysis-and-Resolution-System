<?php
declare(strict_types=1);

function json_response(array $payload, int $status = 200): never
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_success(array $data = [], string $message = 'OK', int $status = 200): never
{
    json_response(['success' => true, 'message' => $message, 'data' => $data], $status);
}

function json_error(string $message, int $status = 400, array $errors = []): never
{
    $payload = ['success' => false, 'message' => $message];
    if ($errors) {
        $payload['errors'] = $errors;
    }
    json_response($payload, $status);
}

/** Decode a JSON request body into an array (400 on invalid JSON). */
function api_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === '' || $raw === false) {
        return [];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        json_error('Invalid JSON body.', 400);
    }
    return $data;
}

/**
 * One-call guard for every API endpoint.
 *   api_guard(['GET'])                          public read endpoint
 *   api_guard(['POST'], ['admin','staff'])      role-protected write; CSRF enforced automatically
 * $roles = null  -> no login required;  [] -> any logged-in user;  [...] -> those roles only.
 */
function api_guard(array $methods = ['GET'], ?array $roles = null, ?bool $csrf = null): void
{
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, $methods, true)) {
        header('Allow: ' . implode(', ', $methods));
        json_error('Method not allowed.', 405);
    }
    if ($roles !== null) {
        if (!auth_check()) {
            json_error('Authentication required.', 401);
        }
        if ($roles !== [] && !auth_has_role(...$roles)) {
            json_error('You do not have permission to perform this action.', 403);
        }
    }
    $csrf ??= !in_array($method, ['GET', 'HEAD'], true);
    if ($csrf && !csrf_verify()) {
        json_error('Invalid or expired security token.', 403);
    }
}
