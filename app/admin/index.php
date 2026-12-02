<?php
require_once __DIR__ . '/../../config/config.php';

requireRole('admin');

// Query All Activity Logs
$stmt = $pdo->query("
    SELECT * 
    FROM activity_logs
    ORDER BY activity_log_created_at DESC
");

$activityLogs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Activity Logs</title>
</head>
<body>
    <h1>Hello, <?= htmlspecialchars($_SESSION['user_username'] ?? 'Admin') ?></h1>
    <p>
        <a href="../auth/signout.php">Sign Out</a>
    </p>

    <h2>Activity Logs</h2>
    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>ID</th>
                <th>User ID</th>
                <th>Email</th>
                <th>Action</th>
                <th>Status</th>
                <th>IP Address</th>
                <th>User Agent</th>
                <th>Timestamp</th>
            </tr>
        </thead>
        <tbody>        
            <?php if (empty($activityLogs)): ?>
                <tr>
                    <td colspan="8" style="text-align: center;">No activity logs found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($activityLogs as $activity): ?>
                    <tr>
                        <td><?= htmlspecialchars($activity['activity_log_id']) ?></td>
                        <td><?= htmlspecialchars($activity['user_id'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($activity['user_email'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($activity['activity_log_action']) ?></td>
                        <td><?= htmlspecialchars($activity['activity_log_status']) ?></td>
                        <td><?= htmlspecialchars($activity['activity_log_ip_address'] ?? '') ?></td>
                        <td><?= htmlspecialchars($activity['activity_log_user_agent'] ?? '') ?></td>
                        <td><?= htmlspecialchars($activity['activity_log_created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>