<?php
// Database connection + session start. Every page includes this file first.

// --- Edit these 4 values only if your MySQL settings are different (XAMPP defaults shown) ---
$DB_HOST = 'localhost';
$DB_NAME = 'cmrs_db';
$DB_USER = 'root';
$DB_PASS = '';        // XAMPP root password is empty by default

// Folder name of the project inside htdocs. URL = http://localhost/cmrs/
define('BASE_URL', '/cmrs');

date_default_timezone_set('Asia/Dhaka');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

try {
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    // Keep MySQL time consistent with PHP time
    $pdo->exec("SET time_zone = '" . date('P') . "'");
} catch (PDOException $ex) {
    http_response_code(500);
    exit('<h2>Database connection failed</h2><p>Make sure MySQL is running in XAMPP, that you imported <code>database/cmrs.sql</code>, and that <code>config/db.php</code> has the right settings.</p>');
}
