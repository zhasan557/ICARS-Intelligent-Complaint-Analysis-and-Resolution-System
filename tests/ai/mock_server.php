<?php
/**
 * TEST-ONLY mock of an external AI provider. Not part of ICARS at runtime and never used by the application.
 * Router script for:  php -S 127.0.0.1:PORT tests/ai/mock_server.php
 *
 * Route:  /s/<scenario>[.<token>]/v1/chat/completions   (OpenAI-compatible wire format)
 *         /s/<scenario>[.<token>]/v1/messages           (Anthropic wire format)
 * The scenario decides how the "provider" misbehaves; every request is recorded to .state/<token>.log
 * so tests can assert what ICARS actually sent (headers included) and how many requests arrived.
 */
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (!preg_match('#^/s/([a-z0-9_]+)(?:\.([a-z0-9]+))?/v1/(chat/completions|messages)$#', $uri, $m)) {
    http_response_code(404);
    header('Content-Type: application/json');
    echo '{"error":{"message":"mock: no such route"}}';
    return true;
}
$scenario = $m[1];
$token    = $m[2] !== '' ? $m[2] : 'default';
$fmt      = $m[3] === 'messages' ? 'anthropic' : 'openai';

$dir = __DIR__ . '/.state';
@mkdir($dir, 0777, true);
$rawBody = file_get_contents('php://input');
$body    = json_decode($rawBody, true) ?: [];
$headers = function_exists('getallheaders') ? getallheaders() : [];
file_put_contents("$dir/$token.log", json_encode(['uri' => $uri, 'headers' => $headers, 'body' => $body]) . "\n", FILE_APPEND | LOCK_EX);

$count = 1;
$fh = fopen("$dir/$token.count", 'c+');
flock($fh, LOCK_EX);
$count = (int)stream_get_contents($fh) + 1;
ftruncate($fh, 0); rewind($fh); fwrite($fh, (string)$count); flock($fh, LOCK_UN); fclose($fh);

$system = $fmt === 'openai' ? ($body['messages'][0]['content'] ?? '') : ($body['system'] ?? '');
preg_match('/TASK: (\w+)/', (string)$system, $tm);
$task = $tm[1] ?? 'ping';
$key  = $headers['Authorization'] ?? $headers['authorization'] ?? $headers['x-api-key'] ?? $headers['X-Api-Key'] ?? '';
$key  = preg_replace('/^Bearer /', '', $key);

function good(string $task): array
{
    return match ($task) {
        'analyze_complaint'    => ['category' => 'IT & Network', 'priority' => 'High', 'severity' => 'High', 'department' => 'IT Support', 'confidence' => 0.94,
                                   'reason' => 'The complaint indicates a network outage affecting many students.',
                                   'recommended_resolution' => ['Check the access point status', 'Verify the network switch', 'Escalate to a network technician if unresolved']],
        'classify_complaint'   => ['category' => 'IT & Network', 'confidence' => 0.9, 'reason' => 'Wi-Fi connectivity problem.'],
        'analyze_priority'     => ['priority' => 'High', 'severity' => 'Medium', 'confidence' => 0.8, 'reason' => 'Many users affected but a workaround exists.'],
        'recommend_department' => ['department' => 'IT Support', 'staff_id' => 7, 'confidence' => 0.8, 'reason' => 'Network issues belong to IT Support.'],
        'recommend_resolution' => ['recommended_resolution' => ['Restart the access point', 'Check the uplink cable', 'Replace the unit if the fault persists'], 'confidence' => 0.85, 'reason' => 'Matches earlier resolved cases.'],
        default                => ['status' => 'ok'],
    };
}
function envelope(string $fmt, string $text, string $finish = 'stop', array $extra = []): string
{
    if ($fmt === 'openai') {
        return json_encode(['id' => 'mock', 'choices' => [['index' => 0, 'message' => ['role' => 'assistant', 'content' => $text] + $extra, 'finish_reason' => $finish]],
                            'usage' => ['prompt_tokens' => 321, 'completion_tokens' => 87]]);
    }
    return json_encode(['id' => 'msg_mock', 'type' => 'message', 'role' => 'assistant', 'content' => [['type' => 'text', 'text' => $text]],
                        'stop_reason' => ['stop' => 'end_turn', 'length' => 'max_tokens', 'content_filter' => 'refusal'][$finish], 'usage' => ['input_tokens' => 321, 'output_tokens' => 87]]);
}
function errorBody(string $fmt, string $type, string $msg): string
{
    return $fmt === 'openai' ? json_encode(['error' => ['message' => $msg, 'type' => $type, 'code' => $type]])
                             : json_encode(['type' => 'error', 'error' => ['type' => $type, 'message' => $msg]]);
}
function out(int $status, string $body, array $headers = []): bool
{
    http_response_code($status);
    header('Content-Type: application/json');
    foreach ($headers as $k => $v) { header("$k: $v"); }
    echo $body;
    return true;
}
$ok = static fn(array $a = null) => json_encode($a ?? good($GLOBALS['task']));

switch ($scenario) {
    case 'ok':               return out(200, envelope($fmt, $ok()));
    case 'ok_fenced':        return out(200, envelope($fmt, "```json\n" . $ok() . "\n```"));
    case 'ok_prose':         return out(200, envelope($fmt, "Here is my analysis:\n" . $ok() . "\nLet me know if you need more."));
    case 'ok_braces':        $g = good($task); if (isset($g['reason'])) { $g['reason'] = 'Reset the {primary} switch and say "done" } now.'; }
                             return out(200, envelope($fmt, "Result: " . json_encode($g)));
    case 'ok_parts':         return out(200, json_encode(['choices' => [['message' => ['content' => [['type' => 'text', 'text' => substr($ok(), 0, 20)], ['type' => 'text', 'text' => substr($ok(), 20)]]], 'finish_reason' => 'stop']]]));
    case 'ok_blocks':        $t = $ok(); return out(200, json_encode(['type' => 'message', 'content' => [['type' => 'text', 'text' => substr($t, 0, 25)], ['type' => 'text', 'text' => substr($t, 25)]], 'stop_reason' => 'end_turn', 'usage' => ['input_tokens' => 5, 'output_tokens' => 6]]));
    case 'invalid_json':     return out(200, envelope($fmt, '{category: IT & Network, priority High'));
    case 'bad_then_ok':      return out(200, envelope($fmt, $count === 1 ? 'Sorry, I think this is a network problem.' : $ok()));
    case 'bad_twice':        return out(200, envelope($fmt, 'still not json'));
    case 'schema_then_ok':   $g = good($task); if ($count === 1 && isset($g['category'])) { $g['category'] = 'Plumbing'; } elseif ($count === 1) { $g['confidence'] = 94; }
                             return out(200, envelope($fmt, json_encode($g)));
    case 'empty':            return out(200, envelope($fmt, ''));
    case 'truncated':        return out(200, envelope($fmt, '{"category":"IT & Netw', 'length'));
    case 'wrong_enum':       $g = good($task); $g['category'] = 'Plumbing'; $g['priority'] = 'Urgent!!'; return out(200, envelope($fmt, json_encode($g)));
    case 'missing_field':    $g = good($task); unset($g['reason']); return out(200, envelope($fmt, json_encode($g)));
    case 'wrong_types':      $g = good($task); $g['confidence'] = 94; return out(200, envelope($fmt, json_encode($g)));
    case 'conf_string':      $g = good($task); $g['confidence'] = '0.9'; return out(200, envelope($fmt, json_encode($g)));
    case 'steps_string':     $g = good($task); $g['recommended_resolution'] = "1. Restart it\n2. Check cable"; return out(200, envelope($fmt, json_encode($g)));
    case 'extra_fields':     $g = good($task) + ['is_admin' => true, 'delete_all' => 'yes', 'note' => 'x']; return out(200, envelope($fmt, json_encode($g)));
    case 'injected':         $g = good($task); $g['department'] = 'Rooftop Hackers'; return out(200, envelope($fmt, json_encode($g)));
    case 'blocked':          return $fmt === 'openai' ? out(200, envelope($fmt, '', 'stop', ['refusal' => 'I cannot help with that.'])) : out(200, envelope($fmt, 'x', 'content_filter'));
    case 'filtered':         return out(200, envelope($fmt, '', 'content_filter'));
    case 'unexpected':       return out(200, '{"foo":"bar","models":[]}');
    case 'html200':          header('Content-Type: text/html'); http_response_code(200); echo '<html><body>Please sign in to the WiFi</body></html>'; return true;
    case 'error200':         return out(200, errorBody('anthropic', 'overloaded_error', 'Overloaded'));
    case 'huge':             return out(200, envelope($fmt, str_repeat('x', 3_000_000)));
    case 'slow_ok':          usleep(500_000); return out(200, envelope($fmt, $ok()));
    case 'timeout':          usleep(2_500_000); return out(200, envelope($fmt, $ok()));
    case 'redirect':         header('Location: http://127.0.0.1:' . $_SERVER['SERVER_PORT'] . '/s/ok.redirected/v1/chat/completions'); http_response_code(302); return true;
    case 's401':             return out(401, errorBody($fmt, 'authentication_error', 'Incorrect API key provided: ' . $key . '. You can find your API key at https://example.com/account.'));
    case 's403':             return out(403, errorBody($fmt, 'permission_error', 'Your key does not have access to this model.'));
    case 's404':             return out(404, errorBody($fmt, 'not_found_error', 'The model `nope` does not exist.'));
    case 's400':             return out(400, errorBody($fmt, 'invalid_request_error', 'messages: field required'));
    case 's422':             return out(422, errorBody($fmt, 'invalid_request_error', 'Unprocessable'));
    case 's429':             return out(429, errorBody($fmt, 'rate_limit_error', 'Rate limit reached for requests'), ['Retry-After' => '1']);
    case 's429_then_ok':     return $count === 1 ? out(429, errorBody($fmt, 'rate_limit_error', 'Rate limit reached'), ['Retry-After' => '1']) : out(200, envelope($fmt, $ok()));
    case 's429_quota':       return out(429, errorBody($fmt, 'insufficient_quota', 'You exceeded your current quota, please check your plan and billing details.'));
    case 's500':             return out(500, errorBody($fmt, 'api_error', 'Internal error'));
    case 's503_then_ok':     return $count < 3 ? out(503, errorBody($fmt, 'api_error', 'Service unavailable')) : out(200, envelope($fmt, $ok()));
    case 's502_html':        header('Content-Type: text/html'); http_response_code(502); echo '<html><h1>502 Bad Gateway</h1></html>'; return true;
    case 's529':             return out(529, errorBody($fmt, 'overloaded_error', 'Overloaded'));
    case 'q_json_mode':      if (isset($body['response_format'])) { return out(400, errorBody($fmt, 'invalid_request_error', "'response_format' of type 'json_object' is not supported with this model.")); }
                             return out(200, envelope($fmt, $ok()));
    case 'q_max_tokens':     if (isset($body['max_tokens'])) { return out(400, errorBody($fmt, 'invalid_request_error', "Unsupported parameter: 'max_tokens' is not supported with this model. Use 'max_completion_tokens' instead.")); }
                             return out(200, envelope($fmt, $ok()));
    case 'q_temperature':    if (isset($body['temperature'])) { return out(400, errorBody($fmt, 'invalid_request_error', "Unsupported value: 'temperature' does not support 0.2 with this model.")); }
                             return out(200, envelope($fmt, $ok()));
    default:                 return out(404, errorBody($fmt, 'not_found_error', 'mock: unknown scenario ' . $scenario));
}
