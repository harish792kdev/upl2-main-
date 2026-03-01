<?php
require __DIR__ . '/../includes/employee_auth.php';

require_method(['POST']);

$token = get_bearer_token();
if ($token !== null && $token !== '') {
    $stmt = db()->prepare('DELETE FROM employee_sessions WHERE token_hash = :token_hash');
    $stmt->execute([':token_hash' => hash_employee_token($token)]);
}

json_response(['detail' => 'Logged out']);

