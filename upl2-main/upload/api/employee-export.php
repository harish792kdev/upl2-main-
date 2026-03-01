<?php
require __DIR__ . '/includes/common.php';

$admin = require_auth();
require_role(['admin', 'staff'], $admin);
require_method(['GET']);

$format = strtolower(trim((string) ($_GET['format'] ?? 'excel')));
$employeeId = (int) ($_GET['employee_id'] ?? 0);

$where = '';
$params = [];
if ($employeeId > 0) {
    $where = 'WHERE e.id = :employee_id';
    $params[':employee_id'] = $employeeId;
}

$sql =
    'SELECT
        e.employee_code,
        e.name,
        e.email,
        e.phone,
        e.designation,
        e.department,
        e.manager_name,
        e.badge_number,
        e.skills,
        a.activity_type,
        a.start_time,
        a.end_time,
        a.priority,
        a.status,
        a.approval_status,
        a.created_at
     FROM employees e
     LEFT JOIN employee_activities a ON a.employee_id = e.id
     ' . $where . '
     ORDER BY e.name ASC, a.created_at DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

if ($format === 'pdf') {
    header('Content-Type: text/html; charset=utf-8');
    echo '<html><head><title>Employee Activity Report</title></head><body>';
    echo '<h2>Employee Activity Report</h2>';
    echo '<p>Generated at UTC: ' . gmdate('Y-m-d H:i:s') . '</p>';
    echo '<table border="1" cellspacing="0" cellpadding="6">';
    echo '<tr><th>Code</th><th>Name</th><th>Dept</th><th>Activity</th><th>Start</th><th>End</th><th>Priority</th><th>Status</th><th>Approval</th></tr>';
    foreach ($rows as $r) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars((string) ($r['employee_code'] ?? '')) . '</td>';
        echo '<td>' . htmlspecialchars((string) ($r['name'] ?? '')) . '</td>';
        echo '<td>' . htmlspecialchars((string) ($r['department'] ?? '')) . '</td>';
        echo '<td>' . htmlspecialchars((string) ($r['activity_type'] ?? '')) . '</td>';
        echo '<td>' . htmlspecialchars((string) ($r['start_time'] ?? '')) . '</td>';
        echo '<td>' . htmlspecialchars((string) ($r['end_time'] ?? '')) . '</td>';
        echo '<td>' . htmlspecialchars((string) ($r['priority'] ?? '')) . '</td>';
        echo '<td>' . htmlspecialchars((string) ($r['status'] ?? '')) . '</td>';
        echo '<td>' . htmlspecialchars((string) ($r['approval_status'] ?? '')) . '</td>';
        echo '</tr>';
    }
    echo '</table></body></html>';
    exit;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="employee_activity_report_' . gmdate('Ymd_His') . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, [
    'Employee Code', 'Name', 'Email', 'Phone', 'Designation', 'Department',
    'Manager', 'Badge Number', 'Skills', 'Activity Type', 'Start Time', 'End Time',
    'Priority', 'Task Status', 'Approval Status', 'Created At',
]);
foreach ($rows as $r) {
    fputcsv($out, [
        $r['employee_code'] ?? '',
        $r['name'] ?? '',
        $r['email'] ?? '',
        $r['phone'] ?? '',
        $r['designation'] ?? '',
        $r['department'] ?? '',
        $r['manager_name'] ?? '',
        $r['badge_number'] ?? '',
        $r['skills'] ?? '',
        $r['activity_type'] ?? '',
        $r['start_time'] ?? '',
        $r['end_time'] ?? '',
        $r['priority'] ?? '',
        $r['status'] ?? '',
        $r['approval_status'] ?? '',
        $r['created_at'] ?? '',
    ]);
}
fclose($out);
exit;

