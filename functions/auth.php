<?php

function loginUser($pdo, $login, $password) {
    $sql = "
        SELECT
            user_id,
            user_email,
            user_username,
            user_password,
            user_role
        FROM users
        WHERE user_email = ?
           OR user_username = ?
        LIMIT 1
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$login, $login]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        return false;
    }

    if (!password_verify($password, trim($user['user_password']))) {
        return false;
    }

    // Only 1 user session at a time: if someone logged in first, the other user cannot log in
    if (hasActiveSession($pdo)) {
        return 'active_session';
    }

    if (!headers_sent()) {
        session_regenerate_id(true);
    }

    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['user_email'] = $user['user_email'];
    $_SESSION['user_username'] = $user['user_username'];
    $_SESSION['user_role'] = $user['user_role'];

    $_SESSION['session_id'] = startUserSession($pdo);

    return true;
}

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        redirect('/index.php');
    }
}

function requireRole($role) {
    requireLogin();

    if ($_SESSION['user_role'] !== $role) {
        http_response_code(403);
        die('Access Denied');
    }
}

// Landing page for each role after sign-in.
function roleHome($role) {
    if ($role === 'manager') {
        return '/app/manager/debts.php';
    }

    return '/app/' . $role . '/index.php';
}
