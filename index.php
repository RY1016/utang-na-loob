<?php
require_once __DIR__ . '/config/config.php';

if (isset($_SESSION['user_id'])) {
    redirect('/app/' . $_SESSION['user_role'] . '/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login === '' || $password === '') {
        $error = 'Invalid login credentials';
        logActivity($pdo, null, $login, 'login', 'failure');
    } else {
        $result = loginUser($pdo, $login, $password);

        if ($result === true) {
            logActivity(
                $pdo,
                $_SESSION['user_id'],
                $_SESSION['user_email'],
                'login',
                'success'
            );

            redirect('/app/' . $_SESSION['user_role'] . '/index.php');
        } elseif ($result === 'active_session') {
            $error = 'A user is already logged in. Only 1 user session is allowed at a time.';
        } else {
            $error = 'Invalid login credentials';
            logActivity($pdo, null, $login, 'login', 'failure');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Login</title>
</head>
<body>
    <?php if ($error !== ''): ?>
        <p style="color: red;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <h1>User Login</h1>
    <form method="POST">
        <p>
            <label>Username or Email:</label><br>
            <input type="text" name="login" value="<?= htmlspecialchars($_POST['login'] ?? '') ?>" required>
        </p>

        <p>
            <label>Password:</label><br>
            <input type="password" name="password" required>
        </p>

        <button type="submit">Sign-In</button>
    </form>
</body>
</html>