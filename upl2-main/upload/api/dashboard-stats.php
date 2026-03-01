<?php
require __DIR__ . '/includes/common.php';

require_method(['GET']);
require_auth();

$pdo = db();

$totalProducts = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$totalCategories = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
$totalInquiries = (int) $pdo->query('SELECT COUNT(*) FROM inquiries')->fetchColumn();
$pendingInquiries = (int) $pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'pending'")->fetchColumn();
$totalContacts = (int) $pdo->query('SELECT COUNT(*) FROM contacts')->fetchColumn();

json_response([
    'total_products' => $totalProducts,
    'total_inquiries' => $totalInquiries,
    'total_contacts' => $totalContacts,
    'pending_inquiries' => $pendingInquiries,
    'total_categories' => $totalCategories,
]);

