<?php
require __DIR__ . '/includes/common.php';

require_method(['POST']);
require_auth();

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

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = (string) $finfo->file($tmp);
$allowed = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
    'image/gif' => 'gif',
];

if (!isset($allowed[$mime])) {
    json_error('Only image uploads are allowed', 422);
}

$cfg = app_config();
$uploadDir = (string) $cfg['upload_dir'];
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
    json_error('Failed to create upload directory', 500);
}

$filename = gmdate('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $allowed[$mime];
$target = rtrim($uploadDir, '/\\') . DIRECTORY_SEPARATOR . $filename;

if (!move_uploaded_file($tmp, $target)) {
    json_error('Failed to save uploaded file', 500);
}

$urlBase = rtrim((string) $cfg['upload_url_base'], '/');
json_response(['url' => $urlBase . '/' . $filename], 201);

