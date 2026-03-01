<?php
require __DIR__ . '/includes/common.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? '');
if (!in_array($method, ['PUT', 'DELETE'], true)) {
    json_error('Method not allowed', 405);
}

require_auth();
$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    json_error('Missing or invalid category id', 422);
}

if ($method === 'PUT') {
    $body = read_json_body();
    $name = trim((string) ($body['name'] ?? ''));
    $description = trim((string) ($body['description'] ?? ''));

    if ($name === '') {
        json_error('Category name is required', 422);
    }

    $exists = db()->prepare('SELECT id FROM categories WHERE id = :id LIMIT 1');
    $exists->execute([':id' => $id]);
    if (!$exists->fetch()) {
        json_error('Category not found', 404);
    }

    $dupe = db()->prepare('SELECT id FROM categories WHERE name = :name AND id <> :id LIMIT 1');
    $dupe->execute([':name' => $name, ':id' => $id]);
    if ($dupe->fetch()) {
        json_error('Category already exists', 409);
    }

    $stmt = db()->prepare(
        'UPDATE categories
         SET name = :name, description = :description, updated_at = UTC_TIMESTAMP()
         WHERE id = :id'
    );
    $stmt->execute([
        ':id' => $id,
        ':name' => $name,
        ':description' => $description !== '' ? $description : null,
    ]);

    json_response(['detail' => 'Category updated']);
}

$stmt = db()->prepare('DELETE FROM categories WHERE id = :id');
$stmt->execute([':id' => $id]);
json_response(['detail' => 'Category deleted']);

