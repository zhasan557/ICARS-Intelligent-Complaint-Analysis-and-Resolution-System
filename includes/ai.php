<?php
declare(strict_types=1);
/**
 * Bridge between ICARS and the AI layer in services/ai/ (namespace Icars\AI).
 * Application code only ever calls ai_service()->analyzeComplaint(...) etc.; it never touches HTTP or API keys.
 */

spl_autoload_register(static function (string $class): void {
    $prefix = 'Icars\\AI\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $file = ICARS_ROOT . '/services/ai/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

/** Shared AIService for this request (configuration is read from config/config.php or AI_* environment variables). */
function ai_service(): \Icars\AI\AIService
{
    static $service = null;
    return $service ??= \Icars\AI\AIService::fromConfig();
}

function ai_config(): \Icars\AI\AIConfig
{
    static $config = null;
    return $config ??= \Icars\AI\AIConfig::load();
}

function ai_configured(): bool
{
    return ai_config()->isConfigured();
}

/** The closed vocabulary the AI must choose from, loaded from the database. */
function ai_context(): \Icars\AI\AIContext
{
    $categories  = db_all('SELECT id, name, description FROM complaint_categories WHERE is_active = 1 ORDER BY id');
    $departments = db_all('SELECT id, name, description FROM departments WHERE is_active = 1 ORDER BY id');
    $levels      = db_all('SELECT id, name, NULL AS description FROM complaint_levels ORDER BY sort_order');
    return new \Icars\AI\AIContext($categories, $departments, $levels);
}
