<?php
require __DIR__ . '/includes/common.php';

require_method(['PUT']);
require_auth();

$id = (int) ($_GET['id'] ?? 0);
$status = trim((string) ($_GET['status'] ?? ''));

if ($id <= 0) {
    json_error('Missing or invalid inquiry id', 422);
}

$allowed = ['pending', 'contacted', 'resolved'];
if (!in_array($status, $allowed, true)) {
    json_error('Invalid status', 422);
}

$stmt = db()->prepare(
    'UPDATE inquiries
     SET status = :status, updated_at = UTC_TIMESTAMP()
     WHERE id = :id'
);
$stmt->execute([
    ':id' => $id,
    ':status' => $status,
]);

json_response(['detail' => 'Status updated']);

