<?php
require __DIR__ . '/includes/employee_auth.php';

$employee = require_employee_auth();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? '');

if ($method === 'GET') {
    json_response(['employee' => $employee]);
}

if ($method === 'PUT') {
    $body = read_json_body();
    $phone = trim((string) ($body['phone'] ?? ''));
    $designation = trim((string) ($body['designation'] ?? ''));
    $department = trim((string) ($body['department'] ?? ''));
    $managerName = trim((string) ($body['manager_name'] ?? $body['managerName'] ?? ''));
    $badgeNumber = trim((string) ($body['badge_number'] ?? $body['badgeNumber'] ?? ''));
    $skills = trim((string) ($body['skills'] ?? ''));

    $stmt = db()->prepare(
        'UPDATE employees
         SET phone = :phone,
             designation = :designation,
             department = :department,
             manager_name = :manager_name,
             badge_number = :badge_number,
             skills = :skills,
             updated_at = UTC_TIMESTAMP()
         WHERE id = :id'
    );
    $stmt->execute([
        ':phone' => $phone === '' ? null : $phone,
        ':designation' => $designation === '' ? null : $designation,
        ':department' => $department === '' ? null : $department,
        ':manager_name' => $managerName === '' ? null : $managerName,
        ':badge_number' => $badgeNumber === '' ? null : $badgeNumber,
        ':skills' => $skills === '' ? null : $skills,
        ':id' => (int) $employee['id'],
    ]);

    json_response(['detail' => 'Profile updated']);
}

json_error('Method not allowed', 405);

