<?php

if (session_status() === PHP_SESSION_NONE) {
    // Own cookie name, so this app and the original IT3A app can be open together.
    session_name('utang_na_loob');
    session_start();
}

require_once(__DIR__ . '/../functions/activity.php');
require_once(__DIR__ . '/../functions/auth.php');
require_once(__DIR__ . '/../functions/redirect.php');
require_once(__DIR__ . '/../functions/sessions.php');
require_once(__DIR__ . '/../functions/debts.php');

define('BASE_URL', 'http://localhost/utang-na-loob');

define('DB_HOST', 'localhost');
define('DB_NAME', 'utang-na-loob_db');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}