<?php
require __DIR__ . '/includes/employee_auth.php';

$employee = require_employee_auth();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? '');

if ($method === 'GET') {
    $stmt = db()->prepare(
        'SELECT id, check_in_at, check_out_at, status, created_at
         FROM employee_attendance
         WHERE employee_id = :employee_id
         ORDER BY check_in_at DESC
         LIMIT 60'
    );
    $stmt->execute([':employee_id' => (int) $employee['id']]);
    json_response(['attendance' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $body = read_json_body();
    $action = strtolower(trim((string) ($body['action'] ?? '')));

    if ($action === 'check_in') {
        $openStmt = db()->prepare(
            'SELECT id FROM employee_attendance
             WHERE employee_id = :employee_id AND check_out_at IS NULL
             ORDER BY check_in_at DESC
             LIMIT 1'
        );
        $openStmt->execute([':employee_id' => (int) $employee['id']]);
        if ($openStmt->fetch()) {
            json_error('Already checked in. Please check out first.', 422);
        }

        $checkInAt = gmdate('Y-m-d H:i:s');
        $hour = (int) gmdate('G');
        $minute = (int) gmdate('i');
        $isLate = ($hour > 9 || ($hour === 9 && $minute > 15));
        $status = $isLate ? 'late' : 'present';

        $ins = db()->prepare(
            'INSERT INTO employee_attendance (employee_id, check_in_at, status, created_at)
             VALUES (:employee_id, :check_in_at, :status, UTC_TIMESTAMP())'
        );
        $ins->execute([
            ':employee_id' => (int) $employee['id'],
            ':check_in_at' => $checkInAt,
            ':status' => $status,
        ]);
        json_response(['detail' => 'Checked in', 'status' => $status], 201);
    }

    if ($action === 'check_out') {
        $openStmt = db()->prepare(
            'SELECT id, check_in_at FROM employee_attendance
             WHERE employee_id = :employee_id AND check_out_at IS NULL
             ORDER BY check_in_at DESC
             LIMIT 1'
        );
        $openStmt->execute([':employee_id' => (int) $employee['id']]);
        $open = $openStmt->fetch();
        if (!$open) {
            json_error('No active check-in found', 422);
        }

        $checkOutAt = gmdate('Y-m-d H:i:s');
        $isEarly = (int) gmdate('G') < 17;
        $status = $isEarly ? 'early_leave' : 'present';

        $upd = db()->prepare(
            'UPDATE employee_attendance
             SET check_out_at = :check_out_at, status = :status
             WHERE id = :id'
        );
        $upd->execute([
            ':check_out_at' => $checkOutAt,
            ':status' => $status,
            ':id' => (int) $open['id'],
        ]);
        json_response(['detail' => 'Checked out', 'status' => $status]);
    }

    json_error('Invalid action', 422);
}

json_error('Method not allowed', 405);

