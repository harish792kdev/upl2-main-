<?php
require __DIR__ . '/includes/common.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? '');

if ($method === 'GET') {
    require_auth();
    $stmt = db()->query(
        'SELECT id, name, company_name, phone, email, location, message, status, created_at
         FROM inquiries
         ORDER BY created_at DESC'
    );
    json_response($stmt->fetchAll());
}

if ($method === 'POST') {
    $body = read_json_body();
    $required = ['name', 'company_name', 'phone', 'email', 'location', 'message'];
    foreach ($required as $field) {
        if (trim((string) ($body[$field] ?? '')) === '') {
            json_error("Field {$field} is required", 422);
        }
    }
    if (!filter_var((string) $body['email'], FILTER_VALIDATE_EMAIL)) {
        json_error('Invalid email', 422);
    }

    $stmt = db()->prepare(
        'INSERT INTO inquiries (
            name, company_name, phone, email, location, message, status, created_at, updated_at
         ) VALUES (
            :name, :company_name, :phone, :email, :location, :message, :status, UTC_TIMESTAMP(), UTC_TIMESTAMP()
         )'
    );
    $stmt->execute([
        ':name' => trim((string) $body['name']),
        ':company_name' => trim((string) $body['company_name']),
        ':phone' => trim((string) $body['phone']),
        ':email' => trim((string) $body['email']),
        ':location' => trim((string) $body['location']),
        ':message' => trim((string) $body['message']),
        ':status' => 'pending',
    ]);

    json_response(['id' => (int) db()->lastInsertId(), 'detail' => 'Inquiry submitted'], 201);
}

json_error('Method not allowed', 405);

