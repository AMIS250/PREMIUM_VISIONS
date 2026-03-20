<?php
session_start();
$action = $_GET['action'] ?? '';
if ($action === 'set') {
    $_SESSION['test_val'] = 'working_' . time();
    echo "<p style='font-family:Arial;font-size:16px;color:green'>✅ Session SET. <a href='?action=get'>Click here to GET it</a></p>";
} elseif ($action === 'get') {
    if (isset($_SESSION['test_val'])) {
        echo "<p style='font-family:Arial;font-size:16px;color:green'>✅ Session is WORKING! Value: " . $_SESSION['test_val'] . "</p>";
        echo "<p style='font-family:Arial'><a href='auth/login.php?role=admin'>Go to Admin Login</a></p>";
    } else {
        echo "<p style='font-family:Arial;font-size:16px;color:red'>❌ Session NOT working. Value missing.</p>";
        echo "<p style='font-family:Arial'>Fix: In php.ini set <code>session.save_path</code> to a writable directory like <code>C:/xampp/tmp</code></p>";
    }
} else {
    echo "<p style='font-family:Arial;font-size:16px'><a href='?action=set' style='color:#c9a96e'>Click here to test sessions</a></p>";
}
echo "<p style='font-family:Arial;font-size:12px;color:#666'>PHP Session save path: " . session_save_path() . "<br>Session ID: " . session_id() . "</p>";
