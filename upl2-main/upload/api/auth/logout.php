<?php
require __DIR__ . '/../includes/common.php';

require_method(['POST']);

$token = get_bearer_token();
if ($token !== null && $token !== '') {
    $stmt = db()->prepare('DELETE FROM auth_tokens WHERE token_hash = :token_hash');
    $stmt->execute([':token_hash' => hash_token($token)]);
}

json_response(['ok' => true]);

