<?php
require_once __DIR__ . '/../../config/config.php';

if (isset($_SESSION['user_id'])) {
    logActivity(
        $pdo,
        $_SESSION['user_id'],
        $_SESSION['user_email'] ?? $_SESSION['user_username'],
        'logout',
        'success'
    );
}

endUserSession($pdo);

// Unset all session variables
$_SESSION = [];

// Destroy session cookie if present
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

session_destroy();

redirect('/index.php');