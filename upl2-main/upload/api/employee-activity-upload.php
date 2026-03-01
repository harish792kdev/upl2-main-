<?php
require __DIR__ . '/includes/employee_auth.php';

require_method(['POST']);
$employee = require_employee_auth();

if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
    json_error('No file uploaded', 422);
}

$file = $_FILES['file'];
if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    json_error('Upload failed', 422);
}

$tmp = (string) ($file['tmp_name'] ?? '');
if ($tmp === '' || !is_uploaded_file($tmp)) {
    json_error('Invalid upload', 422);
}

$size = (int) ($file['size'] ?? 0);
if ($size <= 0 || $size > 10 * 1024 * 1024) {
    json_error('File size must be up to 10MB', 422);
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = (string) $finfo->file($tmp);
$allowed = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
    'image/gif' => 'gif',
    'application/pdf' => 'pdf',
    'application/msword' => 'doc',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
    'application/vnd.ms-excel' => 'xls',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
];

if (!isset($allowed[$mime])) {
    json_error('Unsupported file type', 422);
}

$cfg = app_config();
$baseUploadDir = (string) $cfg['upload_dir'];
$uploadDir = rtrim($baseUploadDir, '/\\') . DIRECTORY_SEPARATOR . 'employee_activities';

if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
    json_error('Failed to create upload directory', 500);
}

$filename = 'emp_' . (int) $employee['id'] . '_' . gmdate('YmdHis') . '_' . bin2hex(random_bytes(5)) . '.' . $allowed[$mime];
$target = $uploadDir . DIRECTORY_SEPARATOR . $filename;
if (!move_uploaded_file($tmp, $target)) {
    json_error('Failed to save uploaded file', 500);
}

$urlBase = rtrim((string) $cfg['upload_url_base'], '/');
json_response(['url' => $urlBase . '/employee_activities/' . $filename], 201);

