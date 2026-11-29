# ICARS AI integration layer (Milestone 5)

```
 your PHP code  ->  AIService  ->  ProviderInterface adapter  ->  HttpClientInterface (cURL)  ->  external AI API
                       |  validate (AIJsonParser + AIResponseValidator)   |  log (ai_request_logs)   |  circuit breaker
```
The AI API is called **only from PHP**. The browser never receives the key, the prompt template or the raw provider response.

## Using it (what later milestones will do)
```php
$result = ai_service()->analyzeComplaint(
    ['title' => $c['title'], 'description' => $c['description'], 'location' => $c['location']],
    ai_context(),                                   // categories / departments / levels from the database
    ['complaint_id' => $c['id'], 'user_id' => auth_id()]
);
if ($result->ok) {
    $result->data;   // validated: category, category_id, priority(_id), severity(_id), department(_id), confidence, reason, recommended_resolution[]
} else {
    $result->error;  // ['code' => 'timeout', 'message' => safe text, 'retryable' => true, ...]  -> keep the complaint, retry later
}
```
Methods: `analyzeComplaint`, `classifyComplaint`, `analyzePriority`, `recommendDepartment` (optional staff candidates),
`recommendResolution` (optional similar resolved complaints), `ping`. None of them throws.

## Files (services/ai/)
| File | Role |
|---|---|
| `AIService.php` | orchestration: prompts, retries/backoff, repair attempt, circuit breaker, validation, logging |
| `Providers/*` | wire formats: `OpenAICompatibleProvider` (OpenAI, Groq, OpenRouter, Ollama, ...), `AnthropicProvider`; add a provider = implement `ProviderInterface` + one line in `ProviderFactory` |
| `CurlHttpClient.php` | cURL transport: TLS verified, no redirects, size cap, timeouts |
| `AIPromptBuilder.php` | prompts; complaint text is JSON-encoded untrusted data |
| `AIJsonParser.php` | extracts one JSON object (handles code fences / surrounding prose) |
| `AIResponseValidator.php` | strict schema + closed vocabularies; nothing unvalidated is returned |
| `AIConfig.php`, `AIContext.php`, `AIResult.php`, `AIException.php` | settings, allowed values, result object, error codes |
| `AIRequestLogger.php`, `AIRedactor.php` | metadata log without secrets; secret scrubbing |
| `CircuitBreaker.php`, `AIState.php` | pause calls after repeated failures; remember provider quirks |

## Error codes
| code | meaning | retried automatically | `retryable` (try again later) |
|---|---|---|---|
| `config_missing` | url/key/model missing or still placeholder, cURL missing | no | no |
| `auth_failed` | 401/403: wrong key or no access to the model | no | no |
| `rate_limited` | 429 (honours Retry-After); quota/billing exhausted is final | yes (not quota) | yes (not quota) |
| `timeout` / `connection_failed` / `server_error` | provider slow, unreachable, 5xx/529 | yes, exponential backoff + jitter | yes |
| `ssl_error` | certificate problem (XAMPP: set `curl.cainfo`) | no | no |
| `bad_request` | 400/404/422: check AI_MODEL / AI_API_URL | no (auto-adjusts rejected optional parameters) | no |
| `invalid_json` / `schema_invalid` / `empty_response` / `truncated` | the AI answered but the answer is unusable | ONE repair attempt | yes |
| `content_blocked` | provider refused / filtered | no | no |
| `unexpected_response` / `response_too_large` | not an AI API response (e.g. captive-portal HTML) | no | no |
| `circuit_open` | paused after N consecutive failures | no | yes |

## Security properties
- Key lives in `config/config.php` (git-ignored, folder denied by `.htaccess`) or `AI_*` environment variables; never in JS/HTML/database/logs.
- Provider error text is scrubbed (a provider that echoes the key back is redacted); request headers are never logged; `var_dump` of config/request hides secrets.
- Redirects are not followed (the key is never forwarded). Plain `http://` is only accepted for localhost.
- Complaint text is untrusted: JSON-encoded inside tags, system prompt forbids following it, and the answer is still restricted to the application's own category/department/priority values.
- AI output is a recommendation: the validator returns only whitelisted fields; extra keys are dropped.

## Tests
`php tests/ai/run_tests.php` (XAMPP: `C:\xampp\php\php.exe tests\ai\run_tests.php`). Needs no internet and no key: it starts a local mock provider on port 18099.
