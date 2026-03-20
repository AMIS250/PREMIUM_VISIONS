<?php
/**
 * ADMIN PASSWORD FIX UTILITY
 * Run this once if admin login is not working: http://localhost/premium-lms/fix_admin.php
 * DELETE this file after use.
 */
$host = 'localhost'; $user = 'root'; $pass = ''; $db = 'premium_lms';
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) { die("DB Error: " . $conn->connect_error); }

$email    = 'udahemukaamiel@gmail.com';
$password = 'Amiel@7777';
$name     = 'System Admin';
$hash     = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

$stmt = $conn->prepare("INSERT INTO admins (email, password, name) VALUES (?,?,?) ON DUPLICATE KEY UPDATE password=VALUES(password), name=VALUES(name)");
$stmt->bind_param('sss', $email, $hash, $name);

if ($stmt->execute()) {
    echo "<h2 style='font-family:Arial;color:green'>✅ Admin password fixed!</h2>";
    echo "<p style='font-family:Arial'>Email: <strong>$email</strong><br>Password: <strong>$password</strong></p>";
    echo "<p style='font-family:Arial;color:red'><strong>Delete this file now for security!</strong></p>";
    echo "<a href='auth/login.php?role=admin' style='background:#c9a96e;color:#0a1628;padding:12px 24px;text-decoration:none;font-weight:bold;border-radius:6px;font-family:Arial'>Go to Admin Login →</a>";
} else {
    echo "<h2 style='color:red'>❌ Failed: " . $conn->error . "</h2>";
}
