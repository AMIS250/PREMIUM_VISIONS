<?php
// Start session safely at the very top (before any output)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================================
// DATABASE CONFIGURATION
// ============================================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'premium_lms');

define('SITE_URL', 'http://localhost/premium-lms');
define('SITE_NAME', 'Aspire Visions LMS');

// Gmail SMTP for PHPMailer
define('MAIL_FROM', 'aspirevisionstrainingcenter@gmail.com');
define('MAIL_FROM_NAME', 'Aspire Visions Training Center');
define('MAIL_PASSWORD', 'otra hpnr hstj axqb');

// Admin credentials
define('ADMIN_EMAIL', 'udahemukaamiel@gmail.com');

function getDB() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die('Database connection failed: ' . $conn->connect_error);
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}

function isStudent() {
    return isset($_SESSION['student_id']);
}
function isTrainer() {
    return isset($_SESSION['trainer_id']);
}
function isAdmin() {
    return isset($_SESSION['admin_id']);
}

function requireStudent() {
    if (!isStudent()) { header('Location: ' . SITE_URL . '/auth/login.php'); exit; }
}
function requireTrainer() {
    if (!isTrainer()) { header('Location: ' . SITE_URL . '/auth/login.php'); exit; }
}
function requireAdmin() {
    if (!isAdmin()) { header('Location: ' . SITE_URL . '/auth/login.php'); exit; }
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function createNotification($db, $user_type, $user_id, $message, $link = '') {
    $stmt = $db->prepare("INSERT INTO notifications (user_type, user_id, message, link) VALUES (?,?,?,?)");
    $stmt->bind_param('siss', $user_type, $user_id, $message, $link);
    $stmt->execute();
}
