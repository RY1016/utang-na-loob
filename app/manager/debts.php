<?php
// app/manager/debts.php
require_once __DIR__ . '/../../config/config.php';

requireRole('manager');

$stmt = $pdo->query("
    SELECT
        d.debt_id,
        d.debt_amount,
        d.debt_due_date,
        d.debt_status,
        u.user_username
    FROM debts d
    INNER JOIN users u ON u.user_id = d.debt_user_id
    ORDER BY d.debt_due_date ASC, d.debt_id DESC
");
$debts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Utang Na Loob - Debts</title>
</head>
<body>
    <h1>Utang Na Loob</h1>
    <p>Logged in as: <strong><?= htmlspecialchars($_SESSION['user_username'] ?? 'Manager') ?></strong> (Manager)</p>

    <nav>
        <a href="debts.php?section=debts">Debts</a> |
        <a href="../auth/signout.php">Sign Out</a>
    </nav>
    <hr>

    <h2>Debts</h2>
    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>ID</th>
                <th>Friend</th>
                <th>Amount</th>
                <th>Due Date</th>
                <th>Overdue</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($debts)): ?>
                <tr><td colspan="6">No debts found.</td></tr>
            <?php else: ?>
                <?php foreach ($debts as $d): ?>
                    <tr>
                        <td><?= htmlspecialchars($d['debt_id']) ?></td>
                        <td><?= htmlspecialchars($d['user_username']) ?></td>
                        <td><?= number_format((float) $d['debt_amount'], 2) ?></td>
                        <td><?= htmlspecialchars($d['debt_due_date']) ?></td>
                        <td><?= htmlspecialchars(overdueLabel($d['debt_due_date'], $d['debt_status'])) ?></td>
                        <td><?= htmlspecialchars($d['debt_status']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
