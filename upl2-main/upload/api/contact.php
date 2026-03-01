<?php
require __DIR__ . '/includes/common.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? '');
if (!in_array($method, ['GET', 'DELETE'], true)) {
    json_error('Method not allowed', 405);
}

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    json_error('Missing or invalid contact id', 422);
}

if ($method === 'GET') {
    require_auth();
    $stmt = db()->prepare(
        'SELECT id, name, email, phone, subject, message, status, created_at
         FROM contacts
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    if (!$row) {
        json_error('Contact not found', 404);
    }
    json_response($row);
}

require_auth();
$stmt = db()->prepare('DELETE FROM contacts WHERE id = :id');
$stmt->execute([':id' => $id]);
json_response(['detail' => 'Contact deleted']);

