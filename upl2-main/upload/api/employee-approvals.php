<?php
require __DIR__ . '/includes/common.php';

$admin = require_auth();
require_role(['admin', 'staff'], $admin);
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? '');

if ($method === 'GET') {
    $status = strtolower(trim((string) ($_GET['status'] ?? 'pending')));
    $allowed = ['pending', 'approved', 'rejected', 'all'];
    if (!in_array($status, $allowed, true)) {
        json_error('Invalid status', 422);
    }

    $where = $status === 'all' ? '' : 'WHERE a.approval_status = :status';
    $sql =
        'SELECT
            a.id, a.employee_id, a.activity_type, a.start_time, a.end_time,
            a.priority, a.status, a.description, a.approval_status, a.approval_note, a.created_at,
            e.name AS employee_name, e.employee_code,
            GROUP_CONCAT(f.file_url ORDER BY f.id SEPARATOR "||") AS file_urls
         FROM employee_activities a
         INNER JOIN employees e ON e.id = a.employee_id
         LEFT JOIN employee_activity_files f ON f.activity_id = a.id
         ' . $where . '
         GROUP BY a.id
         ORDER BY a.created_at DESC
         LIMIT 200';

    $stmt = db()->prepare($sql);
    if ($status !== 'all') {
        $stmt->bindValue(':status', $status, PDO::PARAM_STR);
    }
    $stmt->execute();
    $rows = $stmt->fetchAll();

    foreach ($rows as &$row) {
        $fileUrls = trim((string) ($row['file_urls'] ?? ''));
        $row['files'] = $fileUrls === '' ? [] : explode('||', $fileUrls);
        unset($row['file_urls']);
    }

    json_response(['approvals' => $rows]);
}

if ($method === 'PUT') {
    $body = read_json_body();
    $id = (int) ($body['id'] ?? 0);
    $approvalStatus = strtolower(trim((string) ($body['approval_status'] ?? $body['approvalStatus'] ?? '')));
    $approvalNote = trim((string) ($body['approval_note'] ?? $body['approvalNote'] ?? ''));

    if ($id <= 0) {
        json_error('id is required', 422);
    }
    if (!in_array($approvalStatus, ['approved', 'rejected'], true)) {
        json_error('approval_status must be approved or rejected', 422);
    }

    $upd = db()->prepare(
        'UPDATE employee_activities
         SET approval_status = :approval_status,
             approval_note = :approval_note,
             approved_by = :approved_by,
             approved_at = UTC_TIMESTAMP(),
             updated_at = UTC_TIMESTAMP()
         WHERE id = :id'
    );
    $upd->execute([
        ':approval_status' => $approvalStatus,
        ':approval_note' => $approvalNote === '' ? null : $approvalNote,
        ':approved_by' => (int) $admin['id'],
        ':id' => $id,
    ]);

    if ($upd->rowCount() < 1) {
        json_error('Activity not found', 404);
    }

    json_response(['detail' => 'Approval updated']);
}

json_error('Method not allowed', 405);

