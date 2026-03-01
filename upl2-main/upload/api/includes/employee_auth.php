<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';

function hash_employee_token(string $token): string
{
    return hash('sha256', $token);
}

function require_employee_auth(): array
{
    $token = get_bearer_token();
    if ($token === null || $token === '') {
        json_error('Employee unauthorized', 401);
    }

    $stmt = db()->prepare(
        'SELECT e.id, e.employee_code, e.name, e.email, e.phone, e.designation,
                e.department, e.manager_name, e.badge_number, e.skills, e.is_active
         FROM employee_sessions s
         INNER JOIN employees e ON e.id = s.employee_id
         WHERE s.token_hash = :token_hash
           AND s.expires_at > UTC_TIMESTAMP()
           AND e.is_active = 1
         LIMIT 1'
    );
    $stmt->execute([':token_hash' => hash_employee_token($token)]);
    $employee = $stmt->fetch();
    if (!$employee) {
        json_error('Employee unauthorized', 401);
    }
    return $employee;
}

