<?php
require __DIR__ . '/includes/employee_auth.php';

$employee = require_employee_auth();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? '');

if ($method === 'GET') {
    $sort = strtolower(trim((string) ($_GET['sort'] ?? 'newest')));
    $orderBy = 'a.start_time DESC';
    if ($sort === 'highest') {
        $orderBy = 'FIELD(a.priority, "high", "medium", "low"), a.start_time DESC';
    } elseif ($sort === 'lowest') {
        $orderBy = 'FIELD(a.priority, "low", "medium", "high"), a.start_time DESC';
    }

    $stmt = db()->prepare(
        'SELECT
            a.id, a.activity_type, a.start_time, a.end_time, a.priority, a.status,
            a.description, a.approval_status, a.approval_note, a.created_at,
            GROUP_CONCAT(f.file_url ORDER BY f.id SEPARATOR "||") AS file_urls
         FROM employee_activities a
         LEFT JOIN employee_activity_files f ON f.activity_id = a.id
         WHERE a.employee_id = :employee_id
         GROUP BY a.id
         ORDER BY ' . $orderBy . '
         LIMIT 200'
    );
    $stmt->execute([':employee_id' => (int) $employee['id']]);
    $rows = $stmt->fetchAll();

    foreach ($rows as &$row) {
        $fileUrls = trim((string) ($row['file_urls'] ?? ''));
        $row['files'] = $fileUrls === '' ? [] : explode('||', $fileUrls);
        unset($row['file_urls']);
    }

    json_response(['activities' => $rows]);
}

if ($method === 'POST') {
    $body = read_json_body();
    $activityType = trim((string) ($body['activity_type'] ?? $body['activityType'] ?? ''));
    $startTime = trim((string) ($body['start_time'] ?? $body['startTime'] ?? ''));
    $endTime = trim((string) ($body['end_time'] ?? $body['endTime'] ?? ''));
    $priority = strtolower(trim((string) ($body['priority'] ?? 'medium')));
    $status = strtolower(trim((string) ($body['status'] ?? 'pending')));
    $description = trim((string) ($body['description'] ?? ''));
    $files = $body['files'] ?? [];

    $allowedTypes = ['shop_visit', 'delivery', 'maintenance', 'meeting', 'other'];
    $allowedPriority = ['low', 'medium', 'high'];
    $allowedStatus = ['pending', 'completed', 'follow_up_required'];

    if ($activityType === '' || !in_array($activityType, $allowedTypes, true)) {
        json_error('Invalid activity_type', 422);
    }
    if ($startTime === '' || $endTime === '') {
        json_error('start_time and end_time are required', 422);
    }
    if (!in_array($priority, $allowedPriority, true)) {
        json_error('Invalid priority', 422);
    }
    if (!in_array($status, $allowedStatus, true)) {
        json_error('Invalid status', 422);
    }

    $ins = db()->prepare(
        'INSERT INTO employee_activities (
            employee_id, activity_type, start_time, end_time, priority, status,
            description, approval_status, created_at, updated_at
         ) VALUES (
            :employee_id, :activity_type, :start_time, :end_time, :priority, :status,
            :description, :approval_status, UTC_TIMESTAMP(), UTC_TIMESTAMP()
         )'
    );
    $ins->execute([
        ':employee_id' => (int) $employee['id'],
        ':activity_type' => $activityType,
        ':start_time' => $startTime,
        ':end_time' => $endTime,
        ':priority' => $priority,
        ':status' => $status,
        ':description' => $description === '' ? null : $description,
        ':approval_status' => 'pending',
    ]);
    $activityId = (int) db()->lastInsertId();

    if (is_array($files)) {
        $fileInsert = db()->prepare(
            'INSERT INTO employee_activity_files (activity_id, file_url, file_type, created_at)
             VALUES (:activity_id, :file_url, :file_type, UTC_TIMESTAMP())'
        );
        foreach ($files as $url) {
            $url = trim((string) $url);
            if ($url === '') {
                continue;
            }
            $fileType = 'document';
            if (preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $url)) {
                $fileType = 'photo';
            } elseif (preg_match('/\.(pdf|xls|xlsx|doc|docx)$/i', $url)) {
                $fileType = 'invoice';
            }
            $fileInsert->execute([
                ':activity_id' => $activityId,
                ':file_url' => $url,
                ':file_type' => $fileType,
            ]);
        }
    }

    json_response(['id' => $activityId, 'detail' => 'Activity submitted'], 201);
}

if ($method === 'PUT') {
    $body = read_json_body();
    $id = (int) ($body['id'] ?? 0);
    $status = strtolower(trim((string) ($body['status'] ?? '')));
    $allowedStatus = ['pending', 'completed', 'follow_up_required'];
    if ($id <= 0 || !in_array($status, $allowedStatus, true)) {
        json_error('id and valid status are required', 422);
    }

    $upd = db()->prepare(
        'UPDATE employee_activities
         SET status = :status, updated_at = UTC_TIMESTAMP(), approval_status = "pending"
         WHERE id = :id AND employee_id = :employee_id'
    );
    $upd->execute([
        ':status' => $status,
        ':id' => $id,
        ':employee_id' => (int) $employee['id'],
    ]);
    if ($upd->rowCount() < 1) {
        json_error('Activity not found', 404);
    }

    json_response(['detail' => 'Activity updated']);
}

json_error('Method not allowed', 405);

