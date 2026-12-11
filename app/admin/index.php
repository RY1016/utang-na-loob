<?php
require_once __DIR__ . '/../../config/config.php';

requireRole('admin');

// Hall of Shame: friends ranked by total unpaid amount.
$stmt = $pdo->query("
    SELECT
        u.user_id,
        u.user_username,
        COALESCE((
            SELECT SUM(GREATEST(d.debt_amount - COALESCE((
                SELECT SUM(p.payment_amount)
                FROM payments p
                WHERE p.debt_id = d.debt_id
            ), 0), 0))
            FROM debts d
            WHERE d.debt_user_id = u.user_id
              AND d.debt_status <> 'paid'
        ), 0) AS total_unpaid,
        (
            SELECT MIN(d.debt_due_date)
            FROM debts d
            WHERE d.debt_user_id = u.user_id
              AND d.debt_status <> 'paid'
        ) AS oldest_due
    FROM users u
    WHERE u.user_role = 'user'
    GROUP BY u.user_id, u.user_username
    HAVING total_unpaid > 0
    ORDER BY total_unpaid DESC, oldest_due ASC
");
$shameList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Query All Activity Logs
$filterAction = $_GET['action'] ?? '';
$filterStatus = $_GET['status'] ?? '';

$where  = [];
$params = [];

if ($filterAction !== '') {
    $where[]  = 'activity_log_action = ?';
    $params[] = $filterAction;
}

if ($filterStatus !== '') {
    $where[]  = 'activity_log_status = ?';
    $params[] = $filterStatus;
}

$sql = "SELECT * FROM activity_logs";

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY activity_log_created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$activityLogs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$actionOptions = $pdo->query("
    SELECT DISTINCT activity_log_action
    FROM activity_logs
    ORDER BY activity_log_action
")->fetchAll(PDO::FETCH_COLUMN);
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

    <h2>Hall of Shame</h2>
    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>Friend</th>
                <th>Total Unpaid</th>
                <th>Days Overdue</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($shameList)): ?>
                <tr><td colspan="3">No friends found.</td></tr>
            <?php else: ?>
                <?php foreach ($shameList as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['user_username']) ?></td>
                        <td><?= number_format((float) $row['total_unpaid'], 2) ?></td>
                        <td><?= htmlspecialchars(overdueLabel($row['oldest_due'], 'unpaid')) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <h2>Activity Logs</h2>
    <form method="GET" action="index.php">
        <p>
            <label>Action:</label><br>
            <select name="action">
                <option value="">All actions</option>
                <?php foreach ($actionOptions as $option): ?>
                    <option value="<?= htmlspecialchars($option) ?>" <?= $filterAction === $option ? 'selected' : '' ?>><?= htmlspecialchars($option) ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label>Status:</label><br>
            <select name="status">
                <option value="">All statuses</option>
                <option value="success" <?= $filterStatus === 'success' ? 'selected' : '' ?>>success</option>
                <option value="failure" <?= $filterStatus === 'failure' ? 'selected' : '' ?>>failure</option>
            </select>
        </p>
        <button type="submit">Filter</button>
        <a href="index.php">Clear</a>
    </form>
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
                    <td colspan="8">No activity logs match this filter.</td>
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