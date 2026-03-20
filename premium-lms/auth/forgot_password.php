<?php
require_once '../includes/config.php';
require_once '../includes/mailer.php';

$step    = 'request'; // request | sent
$error   = '';
$success = '';
$role    = $_GET['role'] ?? 'student';
if (!in_array($role, ['student','trainer'])) $role = 'student';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db    = getDB();

    // Auto-create password_resets table if it doesn't exist yet
    $db->query("CREATE TABLE IF NOT EXISTS password_resets (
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

    $email = strtolower(trim($_POST['email'] ?? ''));
    $role  = $_POST['role'] ?? 'student';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Look up user
        $table = ($role === 'trainer') ? 'trainers' : 'students';
        $stmt  = $db->prepare("SELECT id, first_name, last_name, is_verified FROM $table WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!$user) {
            // Security: don't reveal whether email exists — show same success message
            $step = 'sent';
        } elseif (!$user['is_verified']) {
            $error = 'This account has not been email-verified yet. Please verify your account first.';
        } else {
            // Invalidate any previous unused tokens for this user
            $uid_clean = (int)$user['id'];
            $role_clean = ($role === 'trainer') ? 'trainer' : 'student';
            $db->query("UPDATE password_resets SET is_used=1 WHERE user_type='$role_clean' AND user_id=$uid_clean AND is_used=0");

            // Generate secure token
            $token   = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+30 minutes'));
            $uid     = $user['id'];

            $ins = $db->prepare("INSERT INTO password_resets (user_type, user_id, email, token, expires_at) VALUES (?,?,?,?,?)");
            if ($ins === false) {
                error_log("prepare() failed: " . $db->error);
                $step = 'sent'; // fail silently to user
            } else {
                $ins->bind_param('sisss', $role, $uid, $email, $token, $expires);
                $ins->execute();
            }

            // Build reset link
            $resetLink = SITE_URL . '/auth/reset_password.php?token=' . urlencode($token) . '&role=' . urlencode($role);
            $name      = htmlspecialchars($user['first_name'] . ' ' . $user['last_name']);
            $body      = getPasswordResetEmailTemplate($name, $resetLink, $role, 30);

            sendEmail($email, $name, 'Reset Your Aspire Visions Password', $body);

            // Always show "sent" to prevent email enumeration
            $step = 'sent';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Forgot Password — Aspire Visions LMS</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;600;700&family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--navy:#0a1628;--gold:#c9a96e;--gold-light:#e8c87a;--white:#fff;--text-muted:#94a3b8;--border:rgba(201,169,110,0.2);}
*{margin:0;padding:0;box-sizing:border-box;}
body{background:var(--navy);font-family:'Montserrat',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:40px 20px;}
.bg{position:fixed;inset:0;z-index:0;background:radial-gradient(ellipse at 30% 30%,#1a3a5c 0%,transparent 50%),radial-gradient(ellipse at 70% 70%,#0d2035 0%,transparent 50%),var(--navy);}
.grid{position:fixed;inset:0;z-index:1;background-image:linear-gradient(rgba(201,169,110,0.04) 1px,transparent 1px),linear-gradient(90deg,rgba(201,169,110,0.04) 1px,transparent 1px);background-size:60px 60px;}
.card{position:relative;z-index:10;background:rgba(255,255,255,0.04);border:1px solid var(--border);border-radius:24px;padding:56px 52px;width:100%;max-width:520px;backdrop-filter:blur(20px);box-shadow:0 40px 100px rgba(0,0,0,0.4);}

/* Top emblem */
.emblem{width:72px;height:72px;background:linear-gradient(135deg,var(--gold),var(--gold-light));border-radius:18px;display:flex;align-items:center;justify-content:center;font-family:'Cormorant Garamond',serif;font-size:28px;font-weight:700;color:var(--navy);margin:0 auto 24px;box-shadow:0 8px 30px rgba(201,169,110,0.35);}

/* Steps indicator */
.steps{display:flex;align-items:center;justify-content:center;gap:0;margin-bottom:36px;}
.step-dot{width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;flex-shrink:0;transition:all 0.3s;}
.step-dot.done{background:linear-gradient(135deg,var(--gold),var(--gold-light));color:var(--navy);}
.step-dot.active{background:rgba(201,169,110,0.15);border:2px solid var(--gold);color:var(--gold);}
.step-dot.pending{background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);color:rgba(255,255,255,0.3);}
.step-line{flex:1;height:2px;background:rgba(255,255,255,0.08);max-width:60px;}
.step-line.filled{background:linear-gradient(90deg,var(--gold),var(--gold-light));}

.card-title{font-family:'Cormorant Garamond',serif;font-size:30px;color:var(--white);text-align:center;margin-bottom:6px;}
.card-sub{color:var(--text-muted);font-size:13px;text-align:center;margin-bottom:32px;line-height:1.6;}

/* Role toggle */
.role-tabs{display:flex;gap:8px;margin-bottom:24px;background:rgba(255,255,255,0.04);border-radius:10px;padding:4px;}
.role-tab{flex:1;padding:10px;text-align:center;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;transition:all 0.2s;color:var(--text-muted);border:none;background:transparent;font-family:'Montserrat',sans-serif;}
.role-tab.active{background:linear-gradient(135deg,var(--gold),var(--gold-light));color:var(--navy);}

.form-group{margin-bottom:20px;}
.form-group label{display:block;font-size:11px;font-weight:600;letter-spacing:1.5px;text-transform:uppercase;color:var(--gold);margin-bottom:8px;}
.form-group input{width:100%;padding:14px 18px;background:rgba(255,255,255,0.05);border:1px solid var(--border);border-radius:10px;color:var(--white);font-size:14px;font-family:'Montserrat',sans-serif;outline:none;transition:all 0.3s;}
.form-group input:focus{border-color:var(--gold);background:rgba(201,169,110,0.06);}
.form-group input::placeholder{color:rgba(255,255,255,0.2);}

.btn{width:100%;padding:15px;background:linear-gradient(135deg,var(--gold),var(--gold-light));color:var(--navy);font-size:13px;font-weight:700;letter-spacing:2px;text-transform:uppercase;border:none;border-radius:10px;cursor:pointer;transition:all 0.3s;font-family:'Montserrat',sans-serif;}
.btn:hover{transform:translateY(-2px);box-shadow:0 8px 30px rgba(201,169,110,0.4);}

.alert-error{padding:14px 18px;border-radius:10px;margin-bottom:20px;font-size:13px;background:rgba(239,68,68,0.15);border:1px solid rgba(239,68,68,0.3);color:#fca5a5;}
.alert-success{padding:14px 18px;border-radius:10px;margin-bottom:20px;font-size:13px;background:rgba(16,185,129,0.12);border:1px solid rgba(16,185,129,0.25);color:#6ee7b7;}

.back-link{display:block;text-align:center;margin-top:24px;color:var(--text-muted);font-size:13px;text-decoration:none;transition:color 0.2s;}
.back-link:hover{color:var(--gold);}

/* Sent state */
.sent-icon{font-size:72px;text-align:center;margin-bottom:20px;display:block;animation:bounce 1s ease infinite alternate;}
@keyframes bounce{from{transform:translateY(0)} to{transform:translateY(-8px)}}
.info-box{background:rgba(201,169,110,0.08);border:1px solid rgba(201,169,110,0.25);border-radius:12px;padding:18px 20px;margin:20px 0;font-size:13px;color:var(--text-muted);line-height:1.7;}
.info-box strong{color:var(--gold);}

@media(max-width:560px){
    .card{padding:36px 24px !important;}
    .card-title{font-size:24px !important;}
}
</style>
</head>
<body>
<div class="bg"></div>
<div class="grid"></div>

<div class="card">
    <div class="emblem">AV</div>

    <?php if ($step === 'sent'): ?>
    <!-- ── STEP 2: EMAIL SENT ── -->
    <div class="steps">
        <div class="step-dot done">✓</div>
        <div class="step-line filled"></div>
        <div class="step-dot done">✓</div>
        <div class="step-line filled"></div>
        <div class="step-dot active">3</div>
    </div>

    <span class="sent-icon">📧</span>
    <h2 class="card-title">Check Your Email</h2>
    <p class="card-sub">If an account with that email exists, we've sent a password reset link.</p>

    <div class="info-box">
        📬 <strong>What to do next:</strong><br><br>
        1. Open your email inbox<br>
        2. Look for an email from <strong>aspirevisionstrainingcenter@gmail.com</strong><br>
        3. Click the <strong>"Reset My Password"</strong> button in the email<br>
        4. The link expires in <strong>30 minutes</strong><br><br>
        Don't see it? Check your <strong>spam / junk folder</strong>.
    </div>

    <a href="login.php?role=<?= htmlspecialchars($role) ?>" class="btn" style="text-decoration:none;display:block;text-align:center;margin-top:4px;">← Back to Sign In</a>

    <?php else: ?>
    <!-- ── STEP 1: REQUEST RESET ── -->
    <div class="steps">
        <div class="step-dot active">1</div>
        <div class="step-line"></div>
        <div class="step-dot pending">2</div>
        <div class="step-line"></div>
        <div class="step-dot pending">3</div>
    </div>

    <h2 class="card-title">Forgot Password?</h2>
    <p class="card-sub">Enter your registered email address. We'll send you a secure link to reset your password.</p>

    <?php if ($error): ?>
    <div class="alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Role Toggle -->
    <div class="role-tabs">
        <button type="button" class="role-tab <?= $role==='student'?'active':'' ?>" onclick="setRole('student')">🎓 Student</button>
        <button type="button" class="role-tab <?= $role==='trainer'?'active':'' ?>" onclick="setRole('trainer')">📚 Trainer</button>
    </div>

    <form method="POST">
        <input type="hidden" name="role" id="role-field" value="<?= htmlspecialchars($role) ?>">
        <div class="form-group">
            <label>Registered Email Address</label>
            <input type="email" name="email" placeholder="your@email.com" required autofocus
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
        <button type="submit" class="btn">Send Reset Link ✦</button>
    </form>

    <a href="login.php?role=<?= htmlspecialchars($role) ?>" class="back-link">← Back to Sign In</a>
    <?php endif; ?>
</div>

<script>
function setRole(r) {
    document.getElementById('role-field').value = r;
    document.querySelectorAll('.role-tab').forEach(t => t.classList.remove('active'));
    event.currentTarget.classList.add('active');
    window.history.replaceState({}, '', '?role=' + r);
}
</script>
</body>
</html>
