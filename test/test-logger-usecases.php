<?php
require_once __DIR__ . '/../config/config.php';

$user_id = $_SESSION['user_id'] ?? 'test_user';
$user_email = $_SESSION['user_email'] ?? 'test@example.com';

$buttons = [
    'Login',
    'Logout',
    'Create Record',
    'Update Record',
    'Delete Record',
    'View Record',
    'Upload File',
    'Download',
    'Search',
    'Generate Report'
];

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim($_POST['action'] ?? 'test_activity');
    $status = (random_int(0, 1) === 1) ? 'success' : 'failure';

    $success = logActivity(
        $pdo,
        $user_id,
        $user_email,
        $action,
        $status
    );

    if ($success) {
        $color = ($status === 'success') ? 'green' : 'orange';
        $message = "<p style='color: {$color}; font-weight: bold;'>Activity: " . htmlspecialchars($action) .
                   " | Status: " . htmlspecialchars($status) .
                   " | Log Inserted Successfully.</p>";
    } else {
        $message = "<p style='color: red; font-weight: bold;'>Failed to insert activity log.</p>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Logger Use Cases</title>
</head>
<body>
    <h1>Activity Logger Test Suite</h1>
    <?= $message ?>

    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>Action</th>
                <th>Test</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($buttons as $button): ?>
                <tr>
                    <td><?= htmlspecialchars($button) ?></td>
                    <td>
                        <form method="POST">
                            <input type="hidden" name="action" value="<?= htmlspecialchars($button) ?>">  
                            <button type="submit">Test</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>