<?php
require __DIR__ . '/../includes/common.php';
require __DIR__ . '/../includes/employee_auth.php';

require_method(['POST']);

$body = read_json_body();
$employeeCode = trim((string) ($body['employee_code'] ?? $body['employeeCode'] ?? $body['email'] ?? ''));
$password = (string) ($body['password'] ?? '');

if ($employeeCode === '' || $password === '') {
    json_error('employee_code and password are required', 422);
}

$stmt = db()->prepare(
    'SELECT id, employee_code, name, email, phone, designation, department,
            manager_name, badge_number, skills, password_hash, is_active
     FROM employees
     WHERE (employee_code = :code OR email = :email)
       AND is_active = 1
     LIMIT 1'
);
$stmt->execute([':code' => $employeeCode, ':email' => $employeeCode]);
$employee = $stmt->fetch();

if (!$employee) {
    json_error('Invalid credentials', 401);
}

if (!password_verify($password, (string) $employee['password_hash'])) {
    json_error('Invalid credentials', 401);
}

$token = generate_token();
$tokenHash = hash_employee_token($token);
$expiresAt = gmdate('Y-m-d H:i:s', time() + (30 * 86400));

$ins = db()->prepare(
    'INSERT INTO employee_sessions (employee_id, token_hash, expires_at, created_at)
     VALUES (:employee_id, :token_hash, :expires_at, UTC_TIMESTAMP())'
);
$ins->execute([
    ':employee_id' => (int) $employee['id'],
    ':token_hash' => $tokenHash,
    ':expires_at' => $expiresAt,
]);

db()->prepare('UPDATE employees SET last_login_at = UTC_TIMESTAMP() WHERE id = :id')
    ->execute([':id' => (int) $employee['id']]);

unset($employee['password_hash']);

json_response([
    'access_token' => $token,
    'employee' => $employee,
]);

