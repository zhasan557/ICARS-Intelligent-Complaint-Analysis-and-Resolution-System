<?php
declare(strict_types=1);

const ERROR_TITLES = [
    400 => 'Bad Request',
    401 => 'Authentication Required',
    403 => 'Access Denied',
    404 => 'Page Not Found',
    405 => 'Method Not Allowed',
    500 => 'Server Error',
];

/** Append a line to storage/logs/app-YYYY-MM-DD.log. Never throws. */
function log_message(string $level, string $message, array $context = []): void
{
    try {
        $dir = ICARS_ROOT . '/storage/logs';
        $line = sprintf(
            "[%s] %s %s %s\n",
            date('Y-m-d H:i:s'),
            strtoupper($level),
            $message,
            $context ? json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : ''
        );
        @file_put_contents($dir . '/app-' . date('Y-m-d') . '.log', $line, FILE_APPEND | LOCK_EX);
    } catch (Throwable) {
        // logging must never break the request
    }
}

/** Render a standalone error page (HTML). */
function render_error_page(int $code, string $message = ''): void
{
    $title   = ERROR_TITLES[$code] ?? 'Error';
    $message = $message !== '' ? $message : match (true) {
        $code === 403 => 'You do not have permission to access this resource.',
        $code === 404 => 'The page you requested could not be found.',
        default       => 'Something went wrong. Please try again later.',
    };
    if (!headers_sent()) {
        http_response_code($code);
    }
    $pageTitle = $title;
    require ICARS_ROOT . '/components/error_page.php';
}

/** Abort the request with an HTTP error (HTML page or JSON for API requests). */
function abort(int $code, string $message = ''): never
{
    if (is_api_request()) {
        json_error($message !== '' ? $message : (ERROR_TITLES[$code] ?? 'Error'), $code);
    }
    render_error_page($code, $message);
    exit;
}

function register_error_handling(): void
{
    $debug = (bool)config('app.debug', false);
    error_reporting(E_ALL);
    ini_set('display_errors', '0');          // we render errors ourselves
    ini_set('log_errors', '1');
    ini_set('error_log', ICARS_ROOT . '/storage/logs/php-error.log');

    // Convert PHP warnings/notices into exceptions so nothing fails silently.
    set_error_handler(function (int $no, string $str, string $file, int $line): bool {
        if (!(error_reporting() & $no)) {
            return false;
        }
        throw new ErrorException($str, 0, $no, $file, $line);
    });

    set_exception_handler(function (Throwable $ex) use ($debug): void {
        log_message('error', get_class($ex) . ': ' . $ex->getMessage(), [
            'file' => $ex->getFile(), 'line' => $ex->getLine(),
        ]);
        $msg = $debug ? get_class($ex) . ': ' . $ex->getMessage() : '';
        if (is_api_request()) {
            if (!headers_sent()) {
                http_response_code(500);
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode(['success' => false, 'message' => $msg !== '' ? $msg : 'Internal server error.']);
            return;
        }
        try {
            render_error_page(500, $msg);
        } catch (Throwable) {
            echo 'Server error.';
        }
    });

    register_shutdown_function(function (): void {
        $err = error_get_last();
        if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            log_message('fatal', $err['message'], ['file' => $err['file'], 'line' => $err['line']]);
        }
    });
}
