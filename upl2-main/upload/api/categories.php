<?php
require __DIR__ . '/includes/common.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? '');

if ($method === 'GET') {
    $stmt = db()->query(
        'SELECT id, name, description, created_at
         FROM categories
         ORDER BY name ASC'
    );
    json_response($stmt->fetchAll());
}

if ($method === 'POST') {
    require_auth();
    $body = read_json_body();
    $name = trim((string) ($body['name'] ?? ''));
    $description = trim((string) ($body['description'] ?? ''));

    if ($name === '') {
        json_error('Category name is required', 422);
    }

    $exists = db()->prepare('SELECT id FROM categories WHERE name = :name LIMIT 1');
    $exists->execute([':name' => $name]);
    if ($exists->fetch()) {
        json_error('Category already exists', 409);
    }

    $stmt = db()->prepare(
        'INSERT INTO categories (name, description, created_at, updated_at)
         VALUES (:name, :description, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
    );
    $stmt->execute([
        ':name' => $name,
        ':description' => $description !== '' ? $description : null,
    ]);

    json_response(['id' => (int) db()->lastInsertId(), 'detail' => 'Category created'], 201);
}

json_error('Method not allowed', 405);

