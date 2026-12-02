<?php
require_once __DIR__ . '/config/config.php';

echo "<h1>Authentication Diagnostic Test</h1>";

$usersToTest = [
    ['login' => 'admin', 'pass' => 'admin123'],
    ['login' => 'manager', 'pass' => 'manager123'],
    ['login' => 'user', 'pass' => 'password'],
];

foreach ($usersToTest as $test) {
    $login = $test['login'];
    $pass = $test['pass'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_username = ? OR user_email = ?");
    $stmt->execute([$login, $login]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    echo "<h3>Testing account: <code>{$login}</code></h3>";
    if (!$user) {
        echo "<p style='color:red;'>User '{$login}' was NOT found in the database.</p>";
    } else {
        $stored = $user['user_password'];
        $trimmed = trim($stored);
        $hasWhitespace = ($stored !== $trimmed);

        echo "Role: <strong>{$user['user_role']}</strong><br>";
        echo "Stored hash length: " . strlen($stored) . ($hasWhitespace ? " <strong style='color:orange;'>(contains extra whitespace/tabs!)</strong>" : "") . "<br>";

        if (password_verify($pass, $stored)) {
            echo "<p style='color:green;'>SUCCESS: password_verify() matched password '{$pass}' directly!</p>";
        } elseif (password_verify($pass, $trimmed)) {
            echo "<p style='color:orange;'>SUCCESS WITH TRIM: password_verify() matched after trimming whitespace!</p>";
        } else {
            echo "<p style='color:red;'>FAILED: password_verify() did not match password '{$pass}'. Use reset.php to set a new password.</p>";
        }
    }
    echo "<hr>";
}

echo "<p><a href='index.php'>Go to Sign-In Page</a></p>";