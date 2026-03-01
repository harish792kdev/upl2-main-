<?php
require __DIR__ . '/../includes/common.php';

require_method(['POST']);

$body = read_json_body();
$identity = trim((string) ($body['email'] ?? $body['id'] ?? $body['username'] ?? ''));
$password = (string) ($body['password'] ?? '');

if ($identity === '' || $password === '') {
    json_error('ID/Email and password are required', 422);
}

try {
    $stmt = db()->prepare(
        'SELECT id, name, email, password_hash, role, created_at
         FROM users
         WHERE is_active = 1 AND (
             email = :identity_email
             OR name = :identity_name
             OR CAST(id AS CHAR) = :identity_id
         )
         LIMIT 1'
    );
    $stmt->execute([
        ':identity_email' => $identity,
        ':identity_name' => $identity,
        ':identity_id' => $identity,
    ]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    // Backward compatibility for older users schemas (missing role/created_at/is_active).
    if ($e->getCode() !== '42S22') {
        throw $e;
    }
    $stmt = db()->prepare(
        'SELECT id, name, email, password_hash
         FROM users
         WHERE (
             email = :identity_email
             OR name = :identity_name
             OR CAST(id AS CHAR) = :identity_id
         )
         LIMIT 1'
    );
    $stmt->execute([
        ':identity_email' => $identity,
        ':identity_name' => $identity,
        ':identity_id' => $identity,
    ]);
    $user = $stmt->fetch();
    if (is_array($user)) {
        $user['role'] = (string) ($user['role'] ?? 'admin');
        $user['created_at'] = $user['created_at'] ?? null;
    }
}

if (!$user) {
    json_error('Invalid credentials', 401);
}

$storedHash = (string) $user['password_hash'];
$isValid = password_verify($password, $storedHash);
$needsRehashFromLegacy = false;

if (!$isValid && hash_equals($storedHash, $password)) {
    // Allow first-login migration from plain text seed passwords.
    $isValid = true;
    $needsRehashFromLegacy = true;
}

if (!$isValid) {
    json_error('Invalid credentials', 401);
}

if ($needsRehashFromLegacy || password_needs_rehash($storedHash, PASSWORD_DEFAULT)) {
    $newHash = password_hash($password, PASSWORD_DEFAULT);
    try {
        $u = db()->prepare('UPDATE users SET password_hash = :h, updated_at = UTC_TIMESTAMP() WHERE id = :id');
        $u->execute([':h' => $newHash, ':id' => (int) $user['id']]);
    } catch (PDOException $e) {
        // Backward compatibility for older schemas where users.updated_at does not exist.
        if ($e->getCode() !== '42S22') {
            throw $e;
        }
        $u = db()->prepare('UPDATE users SET password_hash = :h WHERE id = :id');
        $u->execute([':h' => $newHash, ':id' => (int) $user['id']]);
    }
}

$token = generate_token();
$tokenHash = hash_token($token);
$ttlDays = (int) (app_config()['token_ttl_days'] ?? 30);
$expiresAt = gmdate('Y-m-d H:i:s', time() + ($ttlDays * 86400));

try {
    $insert = db()->prepare(
        'INSERT INTO auth_tokens (user_id, token_hash, expires_at, created_at)
         VALUES (:user_id, :token_hash, :expires_at, UTC_TIMESTAMP())'
    );
    $insert->bindValue(':user_id', (int) $user['id'], PDO::PARAM_INT);
    $insert->bindValue(':token_hash', $tokenHash, PDO::PARAM_STR);
    $insert->bindValue(':expires_at', $expiresAt, PDO::PARAM_STR);
    $insert->execute();
} catch (PDOException $e) {
    // Backward compatibility for older auth_tokens schemas (missing created_at).
    if ($e->getCode() !== '42S22') {
        throw $e;
    }
    $insert = db()->prepare(
        'INSERT INTO auth_tokens (user_id, token_hash, expires_at)
         VALUES (:user_id, :token_hash, :expires_at)'
    );
    $insert->bindValue(':user_id', (int) $user['id'], PDO::PARAM_INT);
    $insert->bindValue(':token_hash', $tokenHash, PDO::PARAM_STR);
    $insert->bindValue(':expires_at', $expiresAt, PDO::PARAM_STR);
    $insert->execute();
}

unset($user['password_hash']);

json_response([
    'access_token' => $token,
    'user' => $user,
]);
