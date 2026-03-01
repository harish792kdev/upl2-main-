<?php
require __DIR__ . '/includes/common.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? '');

if ($method === 'GET') {
    require_auth();
    $stmt = db()->query(
        'SELECT id, name, email, phone, subject, message, status, created_at
         FROM contacts
         ORDER BY created_at DESC'
    );
    json_response($stmt->fetchAll());
}

if ($method === 'POST') {
    $body = read_json_body();
    $name = trim((string) ($body['name'] ?? ''));
    $email = trim((string) ($body['email'] ?? ''));
    $phone = trim((string) ($body['phone'] ?? ''));
    $subject = trim((string) ($body['subject'] ?? ''));
    $message = trim((string) ($body['message'] ?? ''));

    if ($name === '' || $email === '' || $subject === '' || $message === '') {
        json_error('name, email, subject and message are required', 422);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_error('Invalid email', 422);
    }

    $stmt = db()->prepare(
        'INSERT INTO contacts (
            name, email, phone, subject, message, status, created_at, updated_at
         ) VALUES (
            :name, :email, :phone, :subject, :message, :status, UTC_TIMESTAMP(), UTC_TIMESTAMP()
         )'
    );
    $stmt->execute([
        ':name' => $name,
        ':email' => $email,
        ':phone' => $phone !== '' ? $phone : null,
        ':subject' => $subject,
        ':message' => $message,
        ':status' => 'unread',
    ]);

    json_response(['id' => (int) db()->lastInsertId(), 'detail' => 'Message submitted'], 201);
}

json_error('Method not allowed', 405);

