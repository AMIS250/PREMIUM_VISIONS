<?php
require_once '../includes/config.php';

$token   = trim($_GET['token'] ?? '');
$role    = $_GET['role'] ?? 'student';
$success = false;
$message = '';
$redirect = SITE_URL . '/auth/login.php?role=' . urlencode($role);

if (!$token) {
    $message = 'Invalid verification link. No token provided.';
} else {
    $db  = getDB();
    $now = date('Y-m-d H:i:s');

    if ($role === 'student') {
        $stmt = $db->prepare("SELECT * FROM students WHERE verification_token = ?");
        $stmt->bind_param('s', $token);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!$user) {
            $message = 'Verification link is invalid or has already been used. Try logging in — your account may already be verified.';
        } elseif ($user['is_verified']) {
            $success = true;
            $message = 'Your account is already verified. You can log in now.';
        } elseif ($user['token_expires'] < $now) {
            $message = 'This verification link has expired (valid for 24 hours). Please register again.';
        } else {
            $upd = $db->prepare("UPDATE students SET is_verified = 1, verification_token = NULL, token_expires = NULL WHERE id = ?");
            $upd->bind_param('i', $user['id']);
            if ($upd->execute() && $db->affected_rows >= 0) {
                $success = true;
                $message = 'Email verified successfully! Welcome to Aspire Visions. You can now sign in.';
            } else {
                $message = 'Verification failed due to a database error. Please contact support.';
            }
        }

    } elseif ($role === 'trainer') {
        $stmt = $db->prepare("SELECT * FROM trainers WHERE verification_token = ?");
        $stmt->bind_param('s', $token);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!$user) {
            $message = 'Verification link is invalid or has already been used.';
        } elseif ($user['is_verified']) {
            $success = true;
            $message = 'Your trainer account is already verified. You can log in.';
        } elseif ($user['token_expires'] < $now) {
            $message = 'This verification link has expired. Please register again.';
        } else {
            $upd = $db->prepare("UPDATE trainers SET is_verified = 1, verification_token = NULL, token_expires = NULL WHERE id = ?");
            $upd->bind_param('i', $user['id']);
            if ($upd->execute() && $db->affected_rows >= 0) {
                $success = true;
                $message = 'Trainer account verified successfully! You can now sign in.';
            } else {
                $message = 'Verification failed due to a database error.';
            }
        }
    } else {
        $message = 'Unknown account role.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Verify Account — Aspire Visions LMS</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Montserrat:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--navy:#0a1628;--gold:#c9a96e;--gold-light:#e8c87a;--white:#fff;--text-muted:#94a3b8;--border:rgba(201,169,110,0.2);}
*{margin:0;padding:0;box-sizing:border-box;}
body{background:var(--navy);font-family:'Montserrat',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;}
.bg{position:fixed;inset:0;background:radial-gradient(ellipse at 50% 50%,#1a3a5c 0%,transparent 60%),var(--navy);}
.card{position:relative;z-index:10;text-align:center;background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:24px;padding:64px 56px;max-width:540px;width:90%;backdrop-filter:blur(20px);box-shadow:0 20px 60px rgba(0,0,0,0.4);}
.icon{font-size:72px;margin-bottom:24px;display:block;}
h2{font-family:'Cormorant Garamond',serif;font-size:36px;color:var(--white);margin-bottom:12px;}
p{color:var(--text-muted);font-size:15px;line-height:1.7;margin-bottom:32px;}
.btn{display:inline-block;padding:16px 48px;background:linear-gradient(135deg,var(--gold),var(--gold-light));color:var(--navy);text-decoration:none;border-radius:10px;font-size:13px;font-weight:700;letter-spacing:2px;text-transform:uppercase;transition:all 0.3s;}
.btn:hover{transform:translateY(-2px);box-shadow:0 8px 30px rgba(201,169,110,0.4);}
.success-color{color:#6ee7b7;}
.error-color{color:#fca5a5;}
</style>
</head>
<body>
<div class="bg"></div>
<div class="card">
    <?php if ($success): ?>
        <span class="icon">✅</span>
        <h2 class="success-color">Verified!</h2>
        <p><?= htmlspecialchars($message) ?></p>
        <a href="<?= htmlspecialchars($redirect) ?>" class="btn">Sign In Now ✦</a>
    <?php else: ?>
        <span class="icon">❌</span>
        <h2 class="error-color">Verification Failed</h2>
        <p><?= htmlspecialchars($message) ?></p>
        <a href="<?= htmlspecialchars(SITE_URL . '/auth/login.php?role=' . $role) ?>" class="btn">Go to Login</a>
    <?php endif; ?>
</div>
</body>
</html>
