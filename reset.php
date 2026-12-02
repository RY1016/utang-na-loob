<?php
require_once __DIR__ . '/config/config.php';

// Allow access only from the local computer.
$allowedIPs = ['127.0.0.1', '::1'];

if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', $allowedIPs, true)) {
    http_response_code(403);
    exit('Access denied.');
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';

    if ($email === '' || strlen($newPassword) < 8) {

        $message = 'Enter a valid email and a password of at least 8 characters.';

    } else {

        $stmt = $pdo->prepare("
            SELECT user_id
            FROM users
            WHERE user_email = ?
            LIMIT 1
        ");

        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {

            $message = 'Account not found. Check the email address.';

        } else {

            $newHash = password_hash(
                $newPassword,
                PASSWORD_DEFAULT
            );

            $stmt = $pdo->prepare("
                UPDATE users
                SET user_password = ?
                WHERE user_id = ?
            ");

            $stmt->execute([
                $newHash,
                $user['user_id']
            ]);

            // Clear any lingering unclosed sessions for this user so they aren't locked out
            $clearStmt = $pdo->prepare("
                UPDATE user_sessions
                SET session_end = NOW(),
                    session_duration = TIMESTAMPDIFF(SECOND, session_start, NOW())
                WHERE user_id = ? AND session_end IS NULL
            ");
            $clearStmt->execute([$user['user_id']]);

            $message = 'Password reset successful. You can now sign in.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset</title>
</head>
<body>

    <h1>Reset Account Password</h1>

    <?php if ($message !== ''): ?>
        <p><?= htmlspecialchars($message) ?></p>
        <p><a href="index.php">Back to Sign-In</a></p>
    <?php endif; ?>

    <form method="POST">

        <p>
            <label>Email address:</label><br>
            <input type="email" name="email" required>
        </p>

        <p>
            <label>New password:</label><br>
            <input
                type="password"
                name="new_password"
                minlength="8"
                required
            >
        </p>

        <button type="submit">Reset Password</button>
        <a href="index.php">Cancel</a>

    </form>

</body>
</html>
