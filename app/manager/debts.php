<?php
require_once __DIR__ . '/../../config/config.php';

requireRole('manager');

$section = $_GET['section'] ?? 'debts';
$action  = $_GET['action'] ?? '';

$managerId    = (int) ($_SESSION['user_id'] ?? 0);
$managerEmail = $_SESSION['user_email'] ?? $_SESSION['user_username'] ?? '';

// Friends = users with the user role.
$stmt = $pdo->query("
    SELECT user_id, user_username
    FROM users
    WHERE user_role = 'user'
    ORDER BY user_username
");
$friends = $stmt->fetchAll(PDO::FETCH_ASSOC);

$filterStatus = $_GET['status'] ?? '';

$where  = [];
$params = [];

if ($filterStatus !== '') {
    $where[]  = 'd.debt_status = ?';
    $params[] = $filterStatus;
}

if ($section === 'debts' && $action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int) ($_POST['debt_user_id'] ?? 0);
    $amount = (float) ($_POST['debt_amount'] ?? 0);
    $due    = trim($_POST['debt_due_date'] ?? '');
    $status = $_POST['debt_status'] ?? 'unpaid';

    if (!in_array($status, ['unpaid', 'paid'], true)) {
        $status = 'unpaid';
    }

    if ($userId > 0 && $amount > 0 && $due !== '') {
        $stmt = $pdo->prepare("
            INSERT INTO debts (debt_user_id, debt_amount, debt_due_date, debt_status)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$userId, $amount, $due, $status]);

        logActivity($pdo, $managerId, $managerEmail, 'debt_create', 'success');

        $_SESSION['alert'] = 'Debt saved successfully.';
        redirect('/app/manager/debts.php?section=debts');
    }
}

$debt = null;

if ($section === 'debts' && $action === 'update') {
    $debtId = (int) ($_GET['id'] ?? 0);

    $stmt = $pdo->prepare("SELECT * FROM debts WHERE debt_id = ?");
    $stmt->execute([$debtId]);
    $debt = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $debt) {
        $userId = (int) ($_POST['debt_user_id'] ?? 0);
        $amount = (float) ($_POST['debt_amount'] ?? 0);
        $due    = trim($_POST['debt_due_date'] ?? '');
        $status = $_POST['debt_status'] ?? 'unpaid';

        if (!in_array($status, ['unpaid', 'paid'], true)) {
            $status = 'unpaid';
        }

        if ($userId > 0 && $amount > 0 && $due !== '') {
            $stmt = $pdo->prepare("
                UPDATE debts
                SET debt_user_id = ?,
                    debt_amount = ?,
                    debt_due_date = ?,
                    debt_status = ?
                WHERE debt_id = ?
            ");
            $stmt->execute([$userId, $amount, $due, $status, $debtId]);

            logActivity($pdo, $managerId, $managerEmail, 'debt_update', 'success');

            $_SESSION['alert'] = 'Debt updated successfully.';
            redirect('/app/manager/debts.php?section=debts');
        }
    }
}

if ($section === 'debts' && $action === 'delete') {
    $debtId = (int) ($_GET['id'] ?? 0);

    if ($debtId > 0) {
        $stmt = $pdo->prepare("DELETE FROM debts WHERE debt_id = ?");
        $stmt->execute([$debtId]);

        logActivity($pdo, $managerId, $managerEmail, 'debt_delete', 'success');
        $_SESSION['alert'] = 'Debt deleted successfully.';
    }

    redirect('/app/manager/debts.php?section=debts');
}

if ($section === 'debts' && $action === 'paid') {
    $debtId = (int) ($_GET['id'] ?? 0);

    if ($debtId > 0) {
        $stmt = $pdo->prepare("UPDATE debts SET debt_status = 'paid' WHERE debt_id = ?");
        $stmt->execute([$debtId]);

        logActivity($pdo, $managerId, $managerEmail, 'debt_mark_paid', 'success');
        $_SESSION['alert'] = 'Debt marked as paid.';
    }

    redirect('/app/manager/debts.php?section=debts');
}

if ($section === 'payments' && $action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $debtId = (int) ($_POST['debt_id'] ?? 0);
    $amount = (float) ($_POST['payment_amount'] ?? 0);

    $stmt = $pdo->prepare("SELECT * FROM debts WHERE debt_id = ?");
    $stmt->execute([$debtId]);
    $paymentDebt = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($paymentDebt && $amount > 0) {
        $stmt = $pdo->prepare("
            INSERT INTO payments (debt_id, payment_amount)
            VALUES (?, ?)
        ");
        $stmt->execute([$debtId, $amount]);

        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(payment_amount), 0)
            FROM payments
            WHERE debt_id = ?
        ");
        $stmt->execute([$debtId]);

        if ((float) $stmt->fetchColumn() >= (float) $paymentDebt['debt_amount']) {
            $stmt = $pdo->prepare("UPDATE debts SET debt_status = 'paid' WHERE debt_id = ?");
            $stmt->execute([$debtId]);
        }

        logActivity($pdo, $managerId, $managerEmail, 'payment_create', 'success');

        $_SESSION['alert'] = 'Payment recorded successfully.';
        redirect('/app/manager/debts.php?section=payments&id=' . $debtId);
    }
}

$sql = "
    SELECT
        d.debt_id,
        d.debt_amount,
        d.debt_due_date,
        d.debt_status,
        u.user_username
    FROM debts d
    INNER JOIN users u ON u.user_id = d.debt_user_id
";

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY d.debt_due_date ASC, d.debt_id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$debts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$payments = [];

if ($section === 'payments') {
    $debtId = (int) ($_GET['id'] ?? 0);

    $stmt = $pdo->prepare("
        SELECT d.*, u.user_username
        FROM debts d
        INNER JOIN users u ON u.user_id = d.debt_user_id
        WHERE d.debt_id = ?
    ");
    $stmt->execute([$debtId]);
    $debt = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("
        SELECT *
        FROM payments
        WHERE debt_id = ?
        ORDER BY payment_date DESC, payment_id DESC
    ");
    $stmt->execute([$debtId]);
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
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

    <?php if ($section === 'debts' && ($action === 'create' || $action === 'update')): ?>
        <h2><?= $action === 'update' ? 'Update Debt' : 'Add New Debt' ?></h2>
        <form method="POST">
            <p>
                <label>Friend:</label><br>
                <select name="debt_user_id" required>
                    <option value="">--Select Friend--</option>
                    <?php foreach ($friends as $friend): ?>
                        <option value="<?= $friend['user_id'] ?>" <?= ($debt && (int) $debt['debt_user_id'] === (int) $friend['user_id']) ? 'selected' : '' ?>><?= htmlspecialchars($friend['user_username']) ?></option>
                    <?php endforeach; ?>
                </select>
            </p>
            <p>
                <label>Amount:</label><br>
                <input type="number" name="debt_amount" step="0.01" min="0.01" value="<?= $debt ? htmlspecialchars($debt['debt_amount']) : '' ?>" required>
            </p>
            <p>
                <label>Due Date:</label><br>
                <input type="date" name="debt_due_date" value="<?= $debt ? htmlspecialchars($debt['debt_due_date']) : '' ?>" required>
            </p>
            <p>
                <label>Status:</label><br>
                <select name="debt_status">
                    <option value="unpaid" <?= ($debt && $debt['debt_status'] === 'unpaid') ? 'selected' : '' ?>>unpaid</option>
                    <option value="paid" <?= ($debt && $debt['debt_status'] === 'paid') ? 'selected' : '' ?>>paid</option>
                </select>
            </p>
            <button type="submit"><?= $action === 'update' ? 'Update' : 'Save' ?></button>
            <a href="debts.php?section=debts">Cancel</a>
        </form>

    <?php elseif ($section === 'debts'): ?>
        <h2>Debts</h2>
        <form method="GET" action="debts.php">
            <input type="hidden" name="section" value="debts">
            <p>
                <label>Status:</label><br>
                <select name="status">
                    <option value="">All statuses</option>
                    <option value="unpaid" <?= $filterStatus === 'unpaid' ? 'selected' : '' ?>>unpaid</option>
                    <option value="paid" <?= $filterStatus === 'paid' ? 'selected' : '' ?>>paid</option>
                </select>
            </p>
            <button type="submit">Filter</button>
            <a href="debts.php?section=debts">Clear</a>
        </form>
        <p><a href="debts.php?section=debts&action=create">Add New Debt</a></p>
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Friend</th>
                    <th>Amount</th>
                    <th>Due Date</th>
                    <th>Overdue</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($debts)): ?>
                    <tr><td colspan="7">No debts found.</td></tr>
                <?php else: ?>
                    <?php foreach ($debts as $d): ?>
                        <tr>
                            <td><?= htmlspecialchars($d['debt_id']) ?></td>
                            <td><?= htmlspecialchars($d['user_username']) ?></td>
                            <td><?= number_format((float) $d['debt_amount'], 2) ?></td>
                            <td><?= htmlspecialchars($d['debt_due_date']) ?></td>
                            <td><?= htmlspecialchars(overdueLabel($d['debt_due_date'], $d['debt_status'])) ?></td>
                            <td><?= htmlspecialchars($d['debt_status']) ?></td>
                            <td>
                                <a href="debts.php?section=payments&id=<?= $d['debt_id'] ?>">Pay</a>
                                |
                                <a href="debts.php?section=debts&action=update&id=<?= $d['debt_id'] ?>">Edit</a>
                                |
                                <a href="debts.php?section=debts&action=delete&id=<?= $d['debt_id'] ?>" onclick="return confirm('Are you sure you want to delete this debt?');">Delete</a>
                                |
                                <a href="debts.php?section=debts&action=paid&id=<?= $d['debt_id'] ?>">Mark Paid</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <?php if ($section === 'payments'): ?>
        <h2>Record Payment</h2>
        <?php if ($debt): ?>
            <p>
                Debt #<?= htmlspecialchars($debt['debt_id']) ?>
                for <strong><?= htmlspecialchars($debt['user_username']) ?></strong>
                — <?= number_format((float) $debt['debt_amount'], 2) ?>
                due <?= htmlspecialchars($debt['debt_due_date']) ?>
                (<?= htmlspecialchars(overdueLabel($debt['debt_due_date'], $debt['debt_status'])) ?>)
            </p>
            <form method="POST" action="debts.php?section=payments&action=create&id=<?= (int) $debt['debt_id'] ?>">
                <input type="hidden" name="debt_id" value="<?= (int) $debt['debt_id'] ?>">
                <p>
                    <label>Payment Amount:</label><br>
                    <input type="number" name="payment_amount" step="0.01" min="0.01" required>
                </p>
                <button type="submit">Record Payment</button>
                <a href="debts.php?section=debts">Cancel</a>
            </form>
            <?php
            $paidTotal = 0;

            foreach ($payments as $payment) {
                $paidTotal += (float) $payment['payment_amount'];
            }
            ?>
            <p>
                Paid so far: <strong><?= number_format($paidTotal, 2) ?></strong> |
                Remaining: <strong><?= number_format(max((float) $debt['debt_amount'] - $paidTotal, 0), 2) ?></strong>
            </p>
            <table border="1" cellpadding="6" cellspacing="0">
                <thead>
                    <tr>
                        <th>Payment ID</th>
                        <th>Amount</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($payments)): ?>
                        <tr><td colspan="3">No payments yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td><?= htmlspecialchars($payment['payment_id']) ?></td>
                                <td><?= number_format((float) $payment['payment_amount'], 2) ?></td>
                                <td><?= htmlspecialchars($payment['payment_date']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Debt not found.</p>
        <?php endif; ?>
    <?php endif; ?>
</body>
</html>