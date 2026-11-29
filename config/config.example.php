<?php
/**
 * ICARS configuration template.
 * Copy to config/config.php and edit. config.php is git-ignored (holds secrets).
 */
return [
    'app' => [
        'name'      => 'ICARS',
        'full_name' => 'Intelligent Complaint Analysis and Resolution System',
        'env'       => 'development',     // development | production
        'debug'     => true,              // show detailed errors (development only)
        'base_url'  => '/icars/public',   // URL path of the public/ folder, no trailing slash
        'timezone'  => 'Asia/Dhaka',
    ],
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'icars',
        'user'    => 'root',              // XAMPP default
        'pass'    => '',                  // XAMPP default
        'charset' => 'utf8mb4',
    ],
    'session' => [
        'name'         => 'ICARS_SESSID',
        'idle_timeout' => 1800,           // seconds of inactivity before logout
        'max_lifetime' => 28800,          // absolute session lifetime (8h)
    ],
    'security' => [
        'password_min_length' => 8,
        'max_login_attempts'  => 5,       // failed attempts per email+IP ...
        'lockout_minutes'     => 15,      // ... within this window
        'max_complaints_per_hour' => 10,  // spam protection per user
    ],
    'upload' => [                          // used by later milestones
        'max_size_mb'   => 5,             // per file
        'max_files'     => 3,             // per complaint
        'allowed_ext'   => ['jpg', 'jpeg', 'png', 'pdf', 'docx'],
    ],
    /*
     * ======================= AI SERVICE (Milestone 5) =======================
     * PUT YOUR REAL API KEY HERE, in config/config.php (this example file only holds placeholders).
     *   XAMPP/Windows:  C:\xampp\htdocs\icars\config\config.php
     * config.php is git-ignored and Apache refuses to serve the config/ folder. The key is used only by PHP on the
     * server and is never sent to the browser.  Optional alternative: the environment variables AI_API_URL,
     * AI_API_KEY, AI_MODEL, AI_PROVIDER override these values when set.
     */
    'ai' => [
        // 'groq', 'openai_compatible' (OpenAI and compatible gateways / local Ollama), or 'anthropic'
        'provider' => 'groq',                                                 // AI_PROVIDER

        // FULL endpoint URL of the chat API. Examples:
        //   groq:               https://api.groq.com/openai/v1/chat/completions
        //   openai_compatible:  https://api.openai.com/v1/chat/completions
        //                       https://openrouter.ai/api/v1/chat/completions
        //                       http://localhost:11434/v1/chat/completions   (local Ollama, no internet needed)
        //   anthropic:          https://api.anthropic.com/v1/messages
        'api_url'  => 'https://api.groq.com/openai/v1/chat/completions',      // AI_API_URL

        'api_key'  => 'YOUR_GROQ_API_KEY',                               // AI_API_KEY  <-- paste your real Groq key here
        'model'    => 'openai/gpt-oss-20b',                                      // AI_MODEL    (exact model id from your provider)

        // --- behaviour (defaults are sensible; change only if needed) ---
        'timeout'         => 30,     // seconds to wait for ONE request
        'connect_timeout' => 5,      // seconds to establish the connection
        'total_timeout'   => 60,     // overall budget across all retries (keep below PHP max_execution_time)
        'max_attempts'    => 3,      // 1-5 tries for transient errors (timeout, 429, 5xx)
        'temperature'     => 0.2,    // low = consistent classification
        'max_output_tokens' => 800,
        'json_mode'       => true,   // ask for JSON output where the provider supports it (auto-disabled if rejected)
        'ca_bundle'       => '',     // XAMPP/Windows only if HTTPS fails with a certificate error, e.g. 'C:/xampp/php/extras/ssl/cacert.pem'
        'circuit_threshold' => 5,    // consecutive failures before pausing AI calls ...
        'circuit_cooldown'  => 30,   // ... for this many seconds
        'log_enabled'     => true,   // metadata log in table ai_request_logs (never stores keys)
        'log_payloads'    => false,  // true also stores answer excerpts (may contain personal data)
    ],
];
