<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = '127.0.0.1';
$user = 'root';
$pass = '';
$dbname = 'tech_store';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($host, $user, $pass, $dbname);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    die('<div style="font-family:sans-serif;padding:30px;">
        <h3>Database Connection Failed</h3>
        <p>Start Apache &amp; MySQL in XAMPP and import <b>database.sql</b> in phpMyAdmin.</p>
        <small>' . htmlspecialchars($e->getMessage()) . '</small>
    </div>');
}

// Seed default demo users once if the users table is empty
$res = $conn->query('SELECT COUNT(*) AS cnt FROM users');
if ((int)$res->fetch_assoc()['cnt'] === 0) {
    $adminPass = password_hash('admin123', PASSWORD_DEFAULT);
    $studentPass = password_hash('student123', PASSWORD_DEFAULT);
    $stmt = $conn->prepare('INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)');

    $u = 'admin'; $em = 'admin@store.com'; $r = 'admin';
    $stmt->bind_param('ssss', $u, $em, $adminPass, $r);
    $stmt->execute();

    $u = 'student'; $em = 'student@store.com'; $r = 'customer';
    $stmt->bind_param('ssss', $u, $em, $studentPass, $r);
    $stmt->execute();
    $stmt->close();
}

function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

function finalPrice($price, $discount) {
    return round($price * (1 - ($discount / 100)), 2);
}

function cartCount() {
    return isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
}
