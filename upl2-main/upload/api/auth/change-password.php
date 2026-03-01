<?php
require __DIR__ . '/../includes/common.php';

require_method(['POST']);

$token = get_bearer_token();
if ($token === null || $token === '') {
    json_error('Unauthorized', 401);
}

$stmt = db()->prepare(
    'SELECT u.id, u.password_hash
     FROM auth_tokens t
     INNER JOIN users u ON u.id = t.user_id
     WHERE t.token_hash = :token_hash
       AND t.expires_at > UTC_TIMESTAMP()
       AND u.is_active = 1
     LIMIT 1'
);
$stmt->execute([':token_hash' => hash_token($token)]);
$authUser = $stmt->fetch();

if (!$authUser) {
    json_error('Unauthorized', 401);
}

$body = read_json_body();
$currentPassword = (string) ($body['current_password'] ?? '');
$newPassword = (string) ($body['new_password'] ?? '');

if ($currentPassword === '' || $newPassword === '') {
    json_error('current_password and new_password are required', 422);
}

if (strlen($newPassword) < 6) {
    json_error('New password must be at least 6 characters', 422);
}

$storedHash = (string) $authUser['password_hash'];
$currentValid = password_verify($currentPassword, $storedHash)
    || hash_equals($storedHash, $currentPassword);

if (!$currentValid) {
    json_error('Current password is incorrect', 401);
}

$newHash = password_hash($newPassword, PASSWORD_DEFAULT);
$update = db()->prepare('UPDATE users SET password_hash = :h, updated_at = UTC_TIMESTAMP() WHERE id = :id');
$update->execute([
    ':h' => $newHash,
    ':id' => (int) $authUser['id'],
]);

// Revoke all active tokens for this user so they re-login with the new password.
$revoke = db()->prepare('DELETE FROM auth_tokens WHERE user_id = :id');
$revoke->execute([':id' => (int) $authUser['id']]);

json_response(['detail' => 'Password changed successfully. Please login again.']);
