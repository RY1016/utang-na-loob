<?php
require_once __DIR__ . '/../../config/config.php';

requireRole('user');

$stmt = $pdo->prepare("
    SELECT
        d.*,
        COALESCE((
            SELECT SUM(p.payment_amount)
            FROM payments p
            WHERE p.debt_id = d.debt_id
        ), 0) AS paid_total
    FROM debts d
    WHERE d.debt_user_id = ?
    ORDER BY d.debt_due_date ASC, d.debt_id DESC
");
$stmt->execute([$_SESSION['user_id']]);
$myDebts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$myBalance = 0;

foreach ($myDebts as $debt) {
    if ($debt['debt_status'] !== 'paid') {
        $myBalance += max((float) $debt['debt_amount'] - (float) $debt['paid_total'], 0);
    }
}

$stmt = $pdo->prepare("
    SELECT
        p.payment_id,
        p.payment_amount,
        p.payment_date,
        d.debt_id
    FROM payments p
    INNER JOIN debts d ON d.debt_id = p.debt_id
    WHERE d.debt_user_id = ?
    ORDER BY p.payment_date DESC, p.payment_id DESC
");
$stmt->execute([$_SESSION['user_id']]);
$myPayments = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
    <p>Total balance: <strong><?= number_format($myBalance, 2) ?></strong></p>
    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>ID</th>
                <th>Amount</th>
                <th>Paid</th>
                <th>Remaining</th>
                <th>Due Date</th>
                <th>Status</th>
                <th>Overdue</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($myDebts)): ?>
                <tr><td colspan="7">No debts yet.</td></tr>
            <?php else: ?>
                <?php foreach ($myDebts as $debt): ?>
                    <tr>
                        <td><?= htmlspecialchars($debt['debt_id']) ?></td>
                        <td><?= number_format((float) $debt['debt_amount'], 2) ?></td>
                        <td><?= number_format((float) $debt['paid_total'], 2) ?></td>
                        <td><?= number_format(max((float) $debt['debt_amount'] - (float) $debt['paid_total'], 0), 2) ?></td>
                        <td><?= htmlspecialchars($debt['debt_due_date']) ?></td>
                        <td><?= htmlspecialchars($debt['debt_status']) ?></td>
                        <td><?= htmlspecialchars(overdueLabel($debt['debt_due_date'], $debt['debt_status'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <h2>My Payments</h2>
    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>Debt ID</th>
                <th>Amount Paid</th>
                <th>Payment Date</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($myPayments)): ?>
                <tr><td colspan="3">No payments yet.</td></tr>
            <?php else: ?>
                <?php foreach ($myPayments as $payment): ?>
                    <tr>
                        <td><?= htmlspecialchars($payment['debt_id']) ?></td>
                        <td><?= number_format((float) $payment['payment_amount'], 2) ?></td>
                        <td><?= htmlspecialchars($payment['payment_date']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
