<?php

// Start User Session
function startUserSession($pdo) {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }

    $stmt = $pdo->prepare("
        INSERT INTO user_sessions (user_id, session_start) 
        VALUES (?, NOW())
    ");
    $stmt->execute([$_SESSION['user_id']]);

    return (int) $pdo->lastInsertId();
}

// End User Session
function endUserSession($pdo) {
    if (!isset($_SESSION['session_id'])) {
        if (isset($_SESSION['user_id'])) {
            $stmt = $pdo->prepare("
                UPDATE user_sessions
                SET session_end = NOW(),
                    session_duration = TIMESTAMPDIFF(SECOND, session_start, NOW())
                WHERE user_id = ? AND session_end IS NULL
            ");
            return $stmt->execute([$_SESSION['user_id']]);
        }
        return false;
    }

    $stmt = $pdo->prepare("
        UPDATE user_sessions
        SET session_end = NOW(),
            session_duration = TIMESTAMPDIFF(SECOND, session_start, NOW())
        WHERE session_id = ?
    ");

    return $stmt->execute([$_SESSION['session_id']]);
}

// Check if any user already has an active session (Only 1 user session at a time in the system)
function hasActiveSession($pdo) {
    $stmt = $pdo->query("
        SELECT session_id
        FROM user_sessions
        WHERE session_end IS NULL
        LIMIT 1
    ");
    return (bool) $stmt->fetchColumn();
}

// Check for active session (supports both function signatures)
function hasActiveUserSession($pdo, $user_id = null) {
    return hasActiveSession($pdo);
}