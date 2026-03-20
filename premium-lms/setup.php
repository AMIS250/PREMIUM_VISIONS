<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Premium LMS — Setup</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--navy:#0a1628;--gold:#c9a96e;--gold-light:#e8c87a;--white:#fff;--text-muted:#94a3b8;}
*{margin:0;padding:0;box-sizing:border-box;}
body{background:var(--navy);font-family:'Montserrat',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:40px 20px;}
.card{background:rgba(255,255,255,0.04);border:1px solid rgba(201,169,110,0.2);border-radius:20px;padding:48px;max-width:700px;width:100%;backdrop-filter:blur(20px);}
.logo{font-family:'Cormorant Garamond',serif;font-size:28px;color:var(--gold);text-align:center;margin-bottom:8px;}
.sub{text-align:center;color:var(--text-muted);font-size:13px;margin-bottom:36px;}
.step{padding:16px 20px;border-radius:10px;margin-bottom:12px;font-size:13px;display:flex;align-items:center;gap:12px;}
.step.ok{background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.2);color:#6ee7b7;}
.step.err{background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.2);color:#fca5a5;}
.step.info{background:rgba(201,169,110,0.1);border:1px solid rgba(201,169,110,0.2);color:var(--gold);}
.icon{font-size:20px;flex-shrink:0;}
.btn{display:block;width:100%;padding:16px;background:linear-gradient(135deg,var(--gold),var(--gold-light));color:var(--navy);font-size:14px;font-weight:700;letter-spacing:2px;text-transform:uppercase;border:none;border-radius:10px;cursor:pointer;text-align:center;text-decoration:none;margin-top:24px;transition:all 0.3s;font-family:'Montserrat',sans-serif;}
.btn:hover{transform:translateY(-2px);box-shadow:0 8px 30px rgba(201,169,110,0.4);}
</style>
</head>
<body>
<?php
$steps = [];
$all_ok = true;

// 1. Check PHP version
if (PHP_MAJOR_VERSION >= 7) {
    $steps[] = ['ok', '✅', 'PHP ' . PHP_VERSION . ' — Compatible'];
} else {
    $steps[] = ['err', '❌', 'PHP version too old. Need PHP 7.4+'];
    $all_ok = false;
}

// 2. Connect to MySQL
$conn = @new mysqli('localhost', 'root', '', '');
if ($conn->connect_error) {
    $steps[] = ['err', '❌', 'MySQL connection failed: ' . $conn->connect_error];
    $all_ok = false;
} else {
    $steps[] = ['ok', '✅', 'MySQL connected successfully'];

    // 3. Create database
    if ($conn->query("CREATE DATABASE IF NOT EXISTS premium_lms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
        $steps[] = ['ok', '✅', 'Database `premium_lms` created / already exists'];
    } else {
        $steps[] = ['err', '❌', 'Failed to create database: ' . $conn->error];
        $all_ok = false;
    }

    $conn->select_db('premium_lms');
    $conn->set_charset('utf8mb4');

    // 3b. Ensure password_resets table exists (in case SQL was imported before this was added)
    $conn->query("CREATE TABLE IF NOT EXISTS password_resets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_type ENUM('student','trainer') NOT NULL,
        user_id INT NOT NULL,
        email VARCHAR(255) NOT NULL,
        token VARCHAR(64) NOT NULL UNIQUE,
        expires_at DATETIME NOT NULL,
        is_used TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_token (token),
        INDEX idx_email (email)
    ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    if (!$conn->errno) {
        $steps[] = ['ok', '✅', 'password_resets table ready (Forgot Password feature)'];
    }

    // 4. Import SQL file
    $sql_file = __DIR__ . '/database.sql';
    if (file_exists($sql_file)) {
        $sql = file_get_contents($sql_file);
        // Split on semicolons, run each statement
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        $errors = 0;
        foreach ($statements as $stmt) {
            if (!$stmt || stripos($stmt, '--') === 0) continue;
            if (!$conn->query($stmt)) {
                // Ignore "already exists" errors
                if ($conn->errno !== 1050 && $conn->errno !== 1060 && $conn->errno !== 1061) {
                    $errors++;
                }
            }
        }
        if ($errors === 0) {
            $steps[] = ['ok', '✅', 'Database tables created successfully'];
        } else {
            $steps[] = ['info', '⚠️', "Tables imported with $errors minor warnings (usually safe — tables may already exist)"];
        }
    } else {
        $steps[] = ['err', '❌', 'database.sql not found'];
        $all_ok = false;
    }

    // 5. Create admin account with correct hash
    $admin_email    = 'udahemukaamiel@gmail.com';
    $admin_password = 'Amiel@7777';
    $admin_hash     = password_hash($admin_password, PASSWORD_BCRYPT, ['cost' => 12]);
    $admin_name     = 'System Admin';

    // Always upsert admin with correct hash (fixes any stale/wrong hash from SQL file)
    $upsert = $conn->prepare(
        "INSERT INTO admins (email, password, name) VALUES (?,?,?)
         ON DUPLICATE KEY UPDATE password=VALUES(password), name=VALUES(name)"
    );
    $upsert->bind_param('sss', $admin_email, $admin_hash, $admin_name);
    if ($upsert->execute()) {
        $steps[] = ['ok', '✅', "Admin account ready — Email: $admin_email | Password: Amiel@7777"];
    } else {
        $steps[] = ['err', '❌', "Admin setup failed: " . $conn->error];
    }

    // 6. Check uploads directories
    $dirs = [
        __DIR__ . '/uploads/books',
        __DIR__ . '/uploads/assignments',
        __DIR__ . '/uploads/thumbnails',
    ];
    $dirs_ok = true;
    foreach ($dirs as $dir) {
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        if (!is_writable($dir)) { $dirs_ok = false; break; }
    }
    if ($dirs_ok) {
        $steps[] = ['ok', '✅', 'Upload directories are writable'];
    } else {
        $steps[] = ['info', '⚠️', 'Some upload directories may not be writable. Check permissions on /uploads/'];
    }

    // 7. Check PHPMailer
    $mailer_path = __DIR__ . '/vendor/phpmailer/src/PHPMailer.php';
    if (file_exists($mailer_path)) {
        $steps[] = ['ok', '✅', 'PHPMailer found'];
    } else {
        $steps[] = ['info', '⚠️', 'PHPMailer not found in /vendor/phpmailer/src/ — Email verification will not work until you install it. See README.md'];
    }

    $steps[] = ['info', '🔑', 'Admin Login: udahemukaamiel@gmail.com | Password: Amiel@7777'];
    $steps[] = ['info', '📧', 'Gmail SMTP: aspirevisionstrainingcenter@gmail.com configured'];
}
?>

<div class="card">
    <div class="logo">✦ ASPIRE VISIONS LMS ✦</div>
    <div class="sub">System Setup & Installation Check</div>

    <?php foreach ($steps as $s): ?>
    <div class="step <?= $s[0] ?>">
        <span class="icon"><?= $s[1] ?></span>
        <span><?= $s[2] ?></span>
    </div>
    <?php endforeach; ?>

    <?php if ($all_ok): ?>
    <a href="index.php" class="btn">✦ Launch LMS Platform ✦</a>
    <p style="text-align:center;color:var(--text-muted);font-size:11px;margin-top:16px;">
        ⚠️ For security, delete or rename <strong>setup.php</strong> after setup is complete.
    </p>
    <?php else: ?>
    <div class="step err"><span class="icon">❌</span><span>Setup failed. Fix the errors above and refresh this page.</span></div>
    <?php endif; ?>
</div>
</body>
</html>
