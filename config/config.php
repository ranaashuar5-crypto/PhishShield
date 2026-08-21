<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

date_default_timezone_set('UTC');


if (!function_exists('mb_strlen')) {
    function mb_strlen(string $value): int
    {
        return strlen($value);
    }
}
if (!function_exists('mb_substr')) {
    function mb_substr(string $value, int $start, ?int $length = null): string
    {
        return $length === null ? substr($value, $start) : substr($value, $start, $length);
    }
}

define('APP_NAME', 'PhishShield');
$localConfig = file_exists(__DIR__ . '/local.php') ? require __DIR__ . '/local.php' : [];
define('APP_ENV', getenv('APP_ENV') ?: ($localConfig['app_env'] ?? 'development'));
define('AI_API_URL', rtrim(getenv('AI_API_URL') ?: ($localConfig['ai_api_url'] ?? 'http://127.0.0.1:8000'), '/'));
define('BASE_PATH', dirname(__DIR__));

if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Permissions-Policy: camera=(), microphone=(), geolocation=()");
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; connect-src 'self'");
}

if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
}
