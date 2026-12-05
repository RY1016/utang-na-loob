<?php
require_once __DIR__ . '/../../config/config.php';

requireRole('user');

$stmt = $pdo->prepare("
    SELECT *
    FROM debts
    WHERE debt_user_id = ?
    ORDER BY debt_due_date ASC, debt_id DESC
");
$stmt->execute([$_SESSION['user_id']]);
$myDebts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Utang Na Loob - My Debts</title>
</head>
<body>
    <h1>Hello, <?= htmlspecialchars($_SESSION['user_username'] ?? 'User') ?></h1>
    <p><a href="../auth/signout.php">Sign Out</a></p>
    <hr>

    <h2>My Debts</h2>
    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>ID</th>
                <th>Amount</th>
                <th>Due Date</th>
                <th>Status</th>
                <th>Overdue</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($myDebts)): ?>
                <tr><td colspan="5">No debts yet.</td></tr>
            <?php else: ?>
                <?php foreach ($myDebts as $debt): ?>
                    <tr>
                        <td><?= htmlspecialchars($debt['debt_id']) ?></td>
                        <td><?= number_format((float) $debt['debt_amount'], 2) ?></td>
                        <td><?= htmlspecialchars($debt['debt_due_date']) ?></td>
                        <td><?= htmlspecialchars($debt['debt_status']) ?></td>
                        <td><?= htmlspecialchars(overdueLabel($debt['debt_due_date'], $debt['debt_status'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
