<?php
declare(strict_types=1);

/*
 * Central application bootstrap.
 *
 * Secrets are read from the process environment. Do not put real credentials
 * in this file or in the web root. In production, set APP_ENV=production and
 * FORCE_HTTPS=1 at the web-server/process level.
 */

function env_value(string $name, ?string $default = null): ?string
{
    $value = getenv($name);

    if ($value === false || $value === '') {
        return $default;
    }

    return $value;
}

function env_bool(string $name, bool $default = false): bool
{
    $value = strtolower((string) env_value($name, $default ? '1' : '0'));

    return in_array($value, ['1', 'true', 'yes', 'on'], true);
}

function is_https_request(): bool
{
    return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
}

function security_log(string $event, array $context = []): void
{
    $safeContext = [];

    foreach ($context as $key => $value) {
        if (in_array(strtolower((string) $key), ['password', 'password_hash', 'token', 'csrf_token', 'authorization', 'cookie'], true)) {
            continue;
        }

        $safeContext[$key] = is_scalar($value) || $value === null
            ? $value
            : gettype($value);
    }

    error_log(json_encode([
        'time' => gmdate('c'),
        'event' => $event,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'cli',
        'path' => $_SERVER['REQUEST_URI'] ?? '',
        'context' => $safeContext,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function fail_closed(string $message = 'Shërbimi nuk është i disponueshëm.'): never
{
    http_response_code(503);

    if (PHP_SAPI !== 'cli') {
        echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    }

    exit;
}

/* Production diagnostics: never send stack traces or configuration to users. */
$isProduction = strtolower((string) env_value('APP_ENV', 'production')) === 'production';
date_default_timezone_set((string) env_value('APP_TIMEZONE', 'Europe/Tirane'));
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

$storageRoot = (string) env_value('APP_STORAGE_DIR', __DIR__ . DIRECTORY_SEPARATOR . 'storage');
$logDirectory = $storageRoot;
if (!is_dir($logDirectory)) {
    @mkdir($logDirectory, 0750, true);
}
if (is_dir($logDirectory) && is_writable($logDirectory)) {
    ini_set('error_log', $logDirectory . DIRECTORY_SEPARATOR . 'php-error.log');
}

if (PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'; object-src 'none'; img-src 'self' data:; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; script-src 'self' 'unsafe-inline'; connect-src 'self'");

    if (is_https_request()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }

    /* HTTPS is enforced before any application or cross-origin work. */
    if (env_bool('FORCE_HTTPS', true) && !is_https_request()) {
        security_log('http_request_rejected', ['reason' => 'https_required']);
        http_response_code(426);
        exit('HTTPS is required.');
    }

    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $allowedOrigins = array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env_value('CORS_ALLOWED_ORIGINS', ''))
    )));

    if ($origin !== '') {
        $requestScheme = is_https_request() ? 'https' : 'http';
        $sameOrigin = $origin === $requestScheme . '://' . (string) ($_SERVER['HTTP_HOST'] ?? '');

        if (!$sameOrigin && !in_array($origin, $allowedOrigins, true)) {
            security_log('cors_request_blocked', ['origin' => $origin]);
            http_response_code(403);
            exit('Origin is not allowed.');
        }

        header('Access-Control-Allow-Origin: ' . $origin);
        header('Vary: Origin');
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');
    }

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        http_response_code($origin !== '' ? 204 : 403);
        exit;
    }
}

/* Secure, strict session cookies. The app bootstrap starts one session for all pages. */
if (session_status() !== PHP_SESSION_ACTIVE) {
    $sessionSecure = env_bool('FORCE_HTTPS', true) || is_https_request();
    session_name((string) env_value('SESSION_NAME', 'loku_session'));
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_secure', $sessionSecure ? '1' : '0');
    ini_set('session.cookie_samesite', 'Lax');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $sessionSecure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli');
}

function rate_limit(string $bucket, int $maxRequests, int $windowSeconds): bool
{
    $storageRoot = (string) env_value('APP_STORAGE_DIR', __DIR__ . DIRECTORY_SEPARATOR . 'storage');
    $directory = $storageRoot . DIRECTORY_SEPARATOR . 'rate-limits';
    if (!is_dir($directory)) {
        @mkdir($directory, 0750, true);
    }

    if (!is_dir($directory) || !is_writable($directory)) {
        security_log('rate_limit_unavailable', ['bucket' => $bucket]);
        return false;
    }

    $file = $directory . DIRECTORY_SEPARATOR . hash('sha256', $bucket . '|' . client_ip()) . '.json';
    $handle = @fopen($file, 'c+');
    if ($handle === false || !flock($handle, LOCK_EX)) {
        if (is_resource($handle)) {
            fclose($handle);
        }
        security_log('rate_limit_unavailable', ['bucket' => $bucket]);
        return false;
    }

    $contents = stream_get_contents($handle);
    $state = json_decode($contents ?: '{}', true);
    $now = time();

    if (!is_array($state) || ($state['reset_at'] ?? 0) <= $now) {
        $state = ['count' => 0, 'reset_at' => $now + $windowSeconds];
    }

    $state['count'] = (int) ($state['count'] ?? 0) + 1;
    $allowed = $state['count'] <= $maxRequests;

    ftruncate($handle, 0);
    rewind($handle);
    fwrite($handle, json_encode($state));
    fflush($handle);
    flock($handle, LOCK_UN);
    fclose($handle);

    if (!$allowed) {
        security_log('rate_limit_exceeded', ['bucket' => $bucket]);
    }

    return $allowed;
}

function reject_rate_limit(string $bucket, int $maxRequests, int $windowSeconds): void
{
    if (!rate_limit($bucket, $maxRequests, $windowSeconds)) {
        http_response_code(429);
        header('Retry-After: ' . $windowSeconds);
        exit('Shumë kërkesa. Provo përsëri më vonë.');
    }
}

function csrf_token(): string
{
    $issuedAt = (int) ($_SESSION['csrf_issued_at'] ?? 0);
    if (empty($_SESSION['csrf_token']) || $issuedAt < time() - 7200) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_issued_at'] = time();
    }

    return (string) $_SESSION['csrf_token'];
}

function csrf_input(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf_or_fail(): void
{
    $provided = (string) ($_POST['csrf_token'] ?? '');
    $expected = csrf_token();

    if ($provided === '' || !hash_equals($expected, $provided)) {
        security_log('csrf_validation_failed');
        http_response_code(403);
        exit('Kërkesa nuk është e vlefshme.');
    }
}

function validate_username(string $username): bool
{
    return preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username) === 1;
}

function validate_password(string $password): bool
{
    return strlen($password) >= 12 && strlen($password) <= 256;
}

function validate_text(string $value, int $maxLength, bool $required = true): bool
{
    $length = mb_strlen($value, 'UTF-8');
    return (!$required && $length === 0) || ($length > 0 && $length <= $maxLength);
}

function validate_phone(string $phone): bool
{
    return preg_match('/^[0-9+() .-]{6,30}$/', $phone) === 1;
}

function require_customer(): void
{
    if (empty($_SESSION['klient_id'])) {
        security_log('authorization_denied', ['area' => 'customer']);
        header('Location: hyr.php', true, 303);
        exit;
    }
}

function require_provider(): int
{
    if (empty($_SESSION['parukeri_user_id']) || empty($_SESSION['parukeria_id'])) {
        security_log('authorization_denied', ['area' => 'provider']);
        header('Location: parukeri_hyr.php', true, 303);
        exit;
    }

    return (int) $_SESSION['parukeria_id'];
}

function require_admin(): int
{
    if (empty($_SESSION['admin_id'])) {
        security_log('authorization_denied', ['area' => 'admin']);
        header('Location: admin_login.php', true, 303);
        exit;
    }

    return (int) $_SESSION['admin_id'];
}

/* Database credentials and network policy come only from environment variables. */
$dbRequired = ['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS'];
$missingDbConfig = array_values(array_filter($dbRequired, static fn (string $key): bool => env_value($key) === null));
$conn = null;

if ($missingDbConfig === []) {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        $conn = mysqli_init();
        $conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, (int) env_value('DB_CONNECT_TIMEOUT', '5'));

        if (env_bool('DB_SSL', false)) {
            $ca = env_value('DB_SSL_CA');
            if ($ca === null || !is_file($ca)) {
                throw new RuntimeException('DB_SSL_CA must point to a trusted CA file when DB_SSL=1.');
            }
            $conn->ssl_set(null, null, $ca, null, null);
        }

        $conn->real_connect(
            (string) env_value('DB_HOST'),
            (string) env_value('DB_USER'),
            (string) env_value('DB_PASS'),
            (string) env_value('DB_NAME'),
            (int) env_value('DB_PORT', '3306')
        );
        $conn->set_charset('utf8mb4');
    } catch (Throwable $exception) {
        security_log('database_connection_failed', ['error' => $exception->getMessage()]);
        $conn = null;
    }
} else {
    security_log('database_configuration_missing', ['missing' => implode(',', $missingDbConfig)]);
}

if ($conn === null && PHP_SAPI !== 'cli') {
    fail_closed('Shërbimi nuk është konfiguruar.');
}
