<?php
declare(strict_types=1);

$cfg = require __DIR__ . '/config.php';

$dsn = sprintf(
    'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
    (string) ($cfg['db_host'] ?? ''),
    (int) ($cfg['db_port'] ?? 3306),
    (string) ($cfg['db_name'] ?? '')
);

echo "db_host=" . (string) ($cfg['db_host'] ?? '') . PHP_EOL;
echo "db_port=" . (int) ($cfg['db_port'] ?? 3306) . PHP_EOL;
echo "db_name=" . (string) ($cfg['db_name'] ?? '') . PHP_EOL;
echo "db_user=" . (string) ($cfg['db_user'] ?? '') . PHP_EOL;

try {
    $pdo = new PDO($dsn, (string) ($cfg['db_user'] ?? ''), (string) ($cfg['db_pass'] ?? ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    echo "DB_OK" . PHP_EOL;

    $count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    echo "users_count=" . $count . PHP_EOL;

    $tables = ['users', 'auth_tokens', 'products', 'categories', 'inquiries', 'contacts'];
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE " . $pdo->quote($table));
        echo $table . '=' . ($stmt->fetch() ? 'OK' : 'MISSING') . PHP_EOL;
    }
} catch (Throwable $e) {
    echo get_class($e) . ': ' . $e->getMessage() . PHP_EOL;
}

