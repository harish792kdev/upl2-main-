<?php
require __DIR__ . '/includes/common.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? '');
$user = require_auth();

if ($method === 'GET') {
    $stmt = db()->query(
        'SELECT id, name, email, role, created_at
         FROM users
         WHERE is_active = 1
         ORDER BY created_at DESC'
    );
    json_response($stmt->fetchAll());
}

if ($method === 'POST') {
    require_role(['admin'], $user);
    $body = read_json_body();

    $name = trim((string) ($body['name'] ?? ''));
    $email = trim((string) ($body['email'] ?? ''));
    $password = (string) ($body['password'] ?? '');
    $role = strtolower(trim((string) ($body['role'] ?? 'staff')));

    if ($name === '' || $email === '' || $password === '') {
        json_error('name, email and password are required', 422);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_error('Invalid email', 422);
    }
    if (!in_array($role, ['admin', 'staff'], true)) {
        json_error('Invalid role', 422);
    }

    $exists = db()->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $exists->execute([':email' => $email]);
    if ($exists->fetch()) {
        json_error('Email already exists', 409);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = db()->prepare(
        'INSERT INTO users (name, email, password_hash, role, is_active, created_at, updated_at)
         VALUES (:name, :email, :password_hash, :role, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
    );
    $stmt->execute([
        ':name' => $name,
        ':email' => $email,
        ':password_hash' => $hash,
        ':role' => $role,
    ]);

    json_response(['id' => (int) db()->lastInsertId(), 'detail' => 'User created'], 201);
}

json_error('Method not allowed', 405);

