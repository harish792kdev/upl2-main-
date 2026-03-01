<?php
declare(strict_types=1);

date_default_timezone_set('UTC');

function app_config(): array
{
    static $config = null;
    if ($config === null) {
        $configPath = __DIR__ . '/../config.php';
        if (!file_exists($configPath)) {
            http_response_code(500);
            header('Content-Type: application/json');
            echo json_encode(['detail' => 'Missing api/config.php']);
            exit;
        }
        $config = require $configPath;
    }
    return $config;
}

function handle_cors(): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '') {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Vary: Origin');
    } else {
        header('Access-Control-Allow-Origin: *');
    }
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

function json_response($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}

function json_error(string $detail, int $status = 400, array $extra = []): void
{
    json_response(array_merge(['detail' => $detail], $extra), $status);
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $cfg = app_config();
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $cfg['db_host'],
            (int) $cfg['db_port'],
            $cfg['db_name']
        );

        $pdo = new PDO($dsn, $cfg['db_user'], $cfg['db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

function read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        json_error('Invalid JSON body', 422);
    }
    return $decoded;
}

function require_method(array $methods): void
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? '');
    if (!in_array($method, $methods, true)) {
        json_error('Method not allowed', 405);
    }
}

function get_bearer_token(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if ($header === '' && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        if (is_array($headers)) {
            foreach ($headers as $k => $v) {
                if (strtolower((string) $k) === 'authorization') {
                    $header = (string) $v;
                    break;
                }
            }
        }
    }
    if (!preg_match('/Bearer\s+(.+)/i', $header, $matches)) {
        return null;
    }
    return trim($matches[1]);
}

function hash_token(string $token): string
{
    return hash('sha256', $token);
}

function generate_token(int $bytes = 32): string
{
    return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
}

function require_auth(): array
{
    $token = get_bearer_token();
    if ($token === null || $token === '') {
        json_error('Unauthorized', 401);
    }

    $stmt = db()->prepare(
        'SELECT u.id, u.name, u.email, u.role, u.created_at
         FROM auth_tokens t
         INNER JOIN users u ON u.id = t.user_id
         WHERE t.token_hash = :token_hash
           AND t.expires_at > UTC_TIMESTAMP()
           AND u.is_active = 1
         LIMIT 1'
    );
    $stmt->execute([':token_hash' => hash_token($token)]);
    $user = $stmt->fetch();
    if (!$user) {
        json_error('Unauthorized', 401);
    }
    return $user;
}

function require_role(array $roles, array $user): void
{
    if (!in_array($user['role'] ?? '', $roles, true)) {
        json_error('Forbidden', 403);
    }
}

set_exception_handler(static function (Throwable $e): void {
    error_log(sprintf(
        '[api] %s: %s in %s:%d',
        get_class($e),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine()
    ));

    $cfg = app_config();
    $debug = (bool) ($cfg['debug'] ?? false);
    if ($debug) {
        json_error('Server error: ' . $e->getMessage(), 500);
    }

    json_error('Server error', 500);
});

handle_cors();
