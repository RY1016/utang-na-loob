<?php
require_once __DIR__ . '/../config/config.php';

$user_id = $_SESSION['user_id'] ?? 'test_user';
$user_email = $_SESSION['user_email'] ?? 'test@example.com';

$success = logActivity(
    $pdo,
    $user_id,
    $user_email,
    'test_activity',
    'success'
);

if ($success) {
    echo "Activity log inserted successfully.\n";
} else {
    echo "Failed to insert activity log.\n";
}