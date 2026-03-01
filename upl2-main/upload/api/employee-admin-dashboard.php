<?php
require __DIR__ . '/includes/common.php';

$admin = require_auth();
require_role(['admin', 'staff'], $admin);
require_method(['GET']);

// Per employee analytics
$statsStmt = db()->query(
    'SELECT
        e.id,
        e.employee_code,
        e.name,
        e.department,
        e.designation,
        ROUND(
          100 * SUM(CASE WHEN att.check_in_at IS NOT NULL THEN 1 ELSE 0 END) /
          NULLIF(COUNT(att.id), 0), 2
        ) AS attendance_percent,
        SUM(CASE WHEN act.status = "completed" THEN 1 ELSE 0 END) AS tasks_completed,
        SUM(CASE WHEN act.status IN ("pending","follow_up_required") THEN 1 ELSE 0 END) AS tasks_pending,
        SUM(CASE WHEN att.status = "late" THEN 1 ELSE 0 END) AS late_arrivals,
        SUM(CASE WHEN att.status = "early_leave" THEN 1 ELSE 0 END) AS early_leaves
     FROM employees e
     LEFT JOIN employee_attendance att ON att.employee_id = e.id
     LEFT JOIN employee_activities act ON act.employee_id = e.id
     GROUP BY e.id, e.employee_code, e.name, e.department, e.designation
     ORDER BY e.name ASC'
);
$employeeStats = $statsStmt->fetchAll();

// Notifications
$missedStmt = db()->query(
    'SELECT
        e.id,
        e.name,
        e.employee_code,
        a.check_in_at
     FROM employee_attendance a
     INNER JOIN employees e ON e.id = a.employee_id
     WHERE a.check_out_at IS NULL
       AND a.check_in_at < (UTC_TIMESTAMP() - INTERVAL 10 HOUR)
     ORDER BY a.check_in_at ASC'
);
$forgotCheckout = $missedStmt->fetchAll();

$pendingStmt = db()->query(
    'SELECT
        a.id,
        a.activity_type,
        a.priority,
        a.status,
        a.start_time,
        e.name AS employee_name,
        e.employee_code
     FROM employee_activities a
     INNER JOIN employees e ON e.id = a.employee_id
     WHERE a.approval_status = "pending"
     ORDER BY a.created_at DESC
     LIMIT 100'
);
$pendingApprovals = $pendingStmt->fetchAll();

json_response([
    'employee_stats' => $employeeStats,
    'notifications' => [
        'forgot_checkout' => $forgotCheckout,
        'pending_approvals' => $pendingApprovals,
    ],
]);

