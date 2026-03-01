<?php
require __DIR__ . '/includes/common.php';

$admin = require_auth();
require_role(['admin', 'staff'], $admin);

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? '');

if ($method === 'GET') {
    $stmt = db()->query(
        'SELECT id, employee_code, name, email, phone, designation, department,
                manager_name, badge_number, skills, is_active, created_at, last_login_at
         FROM employees
         ORDER BY created_at DESC'
    );
    json_response(['employees' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $body = read_json_body();

    $name = trim((string) ($body['name'] ?? ''));
    $email = trim((string) ($body['email'] ?? ''));
    $phone = trim((string) ($body['phone'] ?? ''));
    $designation = trim((string) ($body['designation'] ?? ''));
    $department = trim((string) ($body['department'] ?? ''));
    $managerName = trim((string) ($body['manager_name'] ?? $body['managerName'] ?? ''));
    $badgeNumber = trim((string) ($body['badge_number'] ?? $body['badgeNumber'] ?? ''));
    $skills = trim((string) ($body['skills'] ?? ''));
    $employeeCode = trim((string) ($body['employee_code'] ?? $body['employeeCode'] ?? ''));
    $password = (string) ($body['password'] ?? '');

    if ($name === '' || $employeeCode === '' || $password === '') {
        json_error('name, employee_code and password are required', 422);
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_error('email is invalid', 422);
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $ins = db()->prepare(
        'INSERT INTO employees (
            employee_code, name, email, phone, designation, department,
            manager_name, badge_number, skills, password_hash, is_active, created_at, updated_at
         ) VALUES (
            :employee_code, :name, :email, :phone, :designation, :department,
            :manager_name, :badge_number, :skills, :password_hash, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()
         )'
    );
    $ins->execute([
        ':employee_code' => $employeeCode,
        ':name' => $name,
        ':email' => $email === '' ? null : $email,
        ':phone' => $phone === '' ? null : $phone,
        ':designation' => $designation === '' ? null : $designation,
        ':department' => $department === '' ? null : $department,
        ':manager_name' => $managerName === '' ? null : $managerName,
        ':badge_number' => $badgeNumber === '' ? null : $badgeNumber,
        ':skills' => $skills === '' ? null : $skills,
        ':password_hash' => $passwordHash,
    ]);

    json_response([
        'id' => (int) db()->lastInsertId(),
        'employee_code' => $employeeCode,
        'detail' => 'Employee account created',
    ], 201);
}

if ($method === 'PUT') {
    $body = read_json_body();
    $id = (int) ($body['id'] ?? 0);
    $newPassword = (string) ($body['password'] ?? '');
    if ($id <= 0 || $newPassword === '') {
        json_error('id and password are required', 422);
    }

    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = db()->prepare('UPDATE employees SET password_hash = :h, updated_at = UTC_TIMESTAMP() WHERE id = :id');
    $stmt->execute([':h' => $hash, ':id' => $id]);
    if ($stmt->rowCount() < 1) {
        json_error('Employee not found', 404);
    }

    db()->prepare('DELETE FROM employee_sessions WHERE employee_id = :id')->execute([':id' => $id]);
    json_response(['detail' => 'Password reset and sessions revoked']);
}

if ($method === 'DELETE') {
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) {
        json_error('id is required', 422);
    }

    db()->prepare('DELETE FROM employee_sessions WHERE employee_id = :id')->execute([':id' => $id]);
    $stmt = db()->prepare('DELETE FROM employees WHERE id = :id');
    $stmt->execute([':id' => $id]);
    if ($stmt->rowCount() < 1) {
        json_error('Employee not found', 404);
    }

    json_response(['detail' => 'Employee deleted']);
}

json_error('Method not allowed', 405);

