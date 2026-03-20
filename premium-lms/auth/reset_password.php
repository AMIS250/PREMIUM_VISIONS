<?php
require_once '../includes/config.php';
require_once '../includes/mailer.php';

$token   = trim($_GET['token'] ?? $_POST['token'] ?? '');
$role    = trim($_GET['role']  ?? $_POST['role']  ?? 'student');
if (!in_array($role, ['student','trainer'])) $role = 'student';

$step    = 'verify';   // verify | reset | done | invalid
$error   = '';
$user    = null;
$reset   = null;

// ── Validate the token ──────────────────────────────────────
if ($token) {
    $db  = getDB();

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
    $now = date('Y-m-d H:i:s');
    $stmt = $db->prepare("SELECT * FROM password_resets WHERE token = ? AND is_used = 0 AND expires_at > ?");
    $stmt->bind_param('ss', $token, $now);
    $stmt->execute();
    $reset = $stmt->get_result()->fetch_assoc();

    if (!$reset) {
        $step = 'invalid';
    } else {
        $role  = $reset['user_type'];
        $table = ($role === 'trainer') ? 'trainers' : 'students';
        $uid   = $reset['user_id'];
        $ustmt = $db->prepare("SELECT id, first_name, last_name, email FROM $table WHERE id = ?");
        $ustmt->bind_param('i', $uid);
        $ustmt->execute();
        $user = $ustmt->get_result()->fetch_assoc();

        if (!$user) { $step = 'invalid'; }
        else { $step = 'reset'; }
    }
} else {
    $step = 'invalid';
}

// ── Handle password reset POST ──────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 'reset' && isset($_POST['new_password'])) {
    $new_pw  = $_POST['new_password']  ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (strlen($new_pw) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($new_pw !== $confirm) {
        $error = 'Passwords do not match. Please try again.';
    } elseif (!preg_match('/[A-Z]/', $new_pw)) {
        $error = 'Password must contain at least one uppercase letter.';
    } elseif (!preg_match('/[0-9]/', $new_pw)) {
        $error = 'Password must contain at least one number.';
    } else {
        $hash  = password_hash($new_pw, PASSWORD_BCRYPT, ['cost' => 12]);
        $table = ($role === 'trainer') ? 'trainers' : 'students';
        $uid   = $user['id'];

        // Update password
        $upd = $db->prepare("UPDATE $table SET password = ? WHERE id = ?");
        $upd->bind_param('si', $hash, $uid);
        $upd->execute();

        // Mark token as used
        $db->query("UPDATE password_resets SET is_used = 1 WHERE token = '" . $db->real_escape_string($token) . "'");

        // Also invalidate all other tokens for this user
        $db->query("UPDATE password_resets SET is_used = 1 WHERE user_type='$role' AND user_id=$uid");

        $step = 'done';
    }
}

// Calculate time left on token
$timeLeft = '';
if ($reset && $step === 'reset') {
    $diff = strtotime($reset['expires_at']) - time();
    if ($diff > 0) {
        $mins = floor($diff / 60);
        $secs = $diff % 60;
        $timeLeft = $mins . 'm ' . $secs . 's';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Reset Password — Aspire Visions LMS</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;600;700&family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--navy:#0a1628;--gold:#c9a96e;--gold-light:#e8c87a;--white:#fff;--text-muted:#94a3b8;--border:rgba(201,169,110,0.2);}
*{margin:0;padding:0;box-sizing:border-box;}
body{background:var(--navy);font-family:'Montserrat',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:40px 20px;}
.bg{position:fixed;inset:0;z-index:0;background:radial-gradient(ellipse at 30% 30%,#1a3a5c 0%,transparent 50%),radial-gradient(ellipse at 70% 70%,#0d2035 0%,transparent 50%),var(--navy);}
.grid{position:fixed;inset:0;z-index:1;background-image:linear-gradient(rgba(201,169,110,0.04) 1px,transparent 1px),linear-gradient(90deg,rgba(201,169,110,0.04) 1px,transparent 1px);background-size:60px 60px;}
.card{position:relative;z-index:10;background:rgba(255,255,255,0.04);border:1px solid var(--border);border-radius:24px;padding:56px 52px;width:100%;max-width:520px;backdrop-filter:blur(20px);box-shadow:0 40px 100px rgba(0,0,0,0.4);}
.emblem{width:72px;height:72px;background:linear-gradient(135deg,var(--gold),var(--gold-light));border-radius:18px;display:flex;align-items:center;justify-content:center;font-family:'Cormorant Garamond',serif;font-size:28px;font-weight:700;color:var(--navy);margin:0 auto 24px;box-shadow:0 8px 30px rgba(201,169,110,0.35);}
.steps{display:flex;align-items:center;justify-content:center;gap:0;margin-bottom:36px;}
.step-dot{width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;flex-shrink:0;}
.step-dot.done{background:linear-gradient(135deg,var(--gold),var(--gold-light));color:var(--navy);}
.step-dot.active{background:rgba(201,169,110,0.15);border:2px solid var(--gold);color:var(--gold);}
.step-dot.pending{background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);color:rgba(255,255,255,0.3);}
.step-line{flex:1;height:2px;background:rgba(255,255,255,0.08);max-width:60px;}
.step-line.filled{background:linear-gradient(90deg,var(--gold),var(--gold-light));}
.card-title{font-family:'Cormorant Garamond',serif;font-size:30px;color:var(--white);text-align:center;margin-bottom:6px;}
.card-sub{color:var(--text-muted);font-size:13px;text-align:center;margin-bottom:28px;line-height:1.6;}
.form-group{margin-bottom:20px;}
.form-group label{display:block;font-size:11px;font-weight:600;letter-spacing:1.5px;text-transform:uppercase;color:var(--gold);margin-bottom:8px;}
.input-wrap{position:relative;}
.form-group input{width:100%;padding:14px 48px 14px 18px;background:rgba(255,255,255,0.05);border:1px solid var(--border);border-radius:10px;color:var(--white);font-size:14px;font-family:'Montserrat',sans-serif;outline:none;transition:all 0.3s;}
.form-group input:focus{border-color:var(--gold);background:rgba(201,169,110,0.06);}
.form-group input::placeholder{color:rgba(255,255,255,0.2);}
.toggle-pw{position:absolute;right:14px;top:50%;transform:translateY(-50%);cursor:pointer;font-size:18px;user-select:none;opacity:0.5;transition:opacity 0.2s;}
.toggle-pw:hover{opacity:1;}

/* Strength meter */
.strength-wrap{margin-top:8px;}
.strength-bar{height:4px;border-radius:2px;background:rgba(255,255,255,0.1);overflow:hidden;}
.strength-fill{height:100%;border-radius:2px;transition:all 0.3s;width:0%;}
.strength-label{font-size:10px;margin-top:4px;font-weight:600;letter-spacing:1px;}

/* Requirements checklist */
.req-list{margin-top:10px;display:grid;grid-template-columns:1fr 1fr;gap:4px;}
.req{font-size:11px;color:rgba(255,255,255,0.3);display:flex;align-items:center;gap:6px;transition:color 0.2s;}
.req.met{color:#6ee7b7;}
.req::before{content:'○';font-size:10px;flex-shrink:0;}
.req.met::before{content:'●';}

.btn{width:100%;padding:15px;background:linear-gradient(135deg,var(--gold),var(--gold-light));color:var(--navy);font-size:13px;font-weight:700;letter-spacing:2px;text-transform:uppercase;border:none;border-radius:10px;cursor:pointer;transition:all 0.3s;font-family:'Montserrat',sans-serif;margin-top:8px;}
.btn:hover{transform:translateY(-2px);box-shadow:0 8px 30px rgba(201,169,110,0.4);}
.btn:disabled{opacity:0.5;cursor:not-allowed;transform:none;}
.alert-error{padding:14px 18px;border-radius:10px;margin-bottom:20px;font-size:13px;background:rgba(239,68,68,0.15);border:1px solid rgba(239,68,68,0.3);color:#fca5a5;}
.back-link{display:block;text-align:center;margin-top:22px;color:var(--text-muted);font-size:13px;text-decoration:none;transition:color 0.2s;}
.back-link:hover{color:var(--gold);}

/* Timer badge */
.timer-badge{display:inline-flex;align-items:center;gap:6px;background:rgba(201,169,110,0.1);border:1px solid rgba(201,169,110,0.25);border-radius:20px;padding:5px 14px;font-size:12px;color:var(--gold);margin-bottom:20px;}
.timer-badge.warning{background:rgba(239,68,68,0.1);border-color:rgba(239,68,68,0.3);color:#fca5a5;}

/* Done & Invalid states */
.big-icon{font-size:72px;text-align:center;margin-bottom:20px;display:block;}
.done-card{background:rgba(16,185,129,0.08);border:1px solid rgba(16,185,129,0.2);border-radius:12px;padding:20px;margin:20px 0;font-size:13px;color:#6ee7b7;line-height:1.8;}
.invalid-card{background:rgba(239,68,68,0.08);border:1px solid rgba(239,68,68,0.2);border-radius:12px;padding:20px;margin:20px 0;font-size:13px;color:#fca5a5;line-height:1.8;}

/* User info bar */
.user-bar{display:flex;align-items:center;gap:12px;background:rgba(255,255,255,0.04);border:1px solid var(--border);border-radius:10px;padding:12px 16px;margin-bottom:20px;}
.user-avatar{width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,var(--gold),var(--gold-light));display:flex;align-items:center;justify-content:center;font-weight:700;color:var(--navy);font-size:16px;flex-shrink:0;}
.user-info-name{font-size:13px;font-weight:600;color:var(--white);}
.user-info-role{font-size:11px;color:var(--gold);text-transform:uppercase;letter-spacing:1px;}

@media(max-width:560px){
    .card{padding:36px 24px !important;}
    .req-list{grid-template-columns:1fr !important;}
}
</style>
</head>
<body>
<div class="bg"></div>
<div class="grid"></div>

<div class="card">
    <div class="emblem">AV</div>

    <?php if ($step === 'invalid'): ?>
    <!-- ── INVALID / EXPIRED TOKEN ── -->
    <span class="big-icon">⏰</span>
    <h2 class="card-title" style="color:#fca5a5;">Link Expired</h2>
    <p class="card-sub">This password reset link is invalid or has expired.</p>
    <div class="invalid-card">
        Reset links are valid for <strong>30 minutes only</strong>.<br>
        Please request a new one below.
    </div>
    <a href="forgot_password.php?role=<?= urlencode($role) ?>" class="btn" style="text-decoration:none;display:block;text-align:center;">Request New Link ✦</a>
    <a href="login.php?role=<?= urlencode($role) ?>" class="back-link">← Back to Sign In</a>

    <?php elseif ($step === 'done'): ?>
    <!-- ── PASSWORD RESET SUCCESS ── -->
    <div class="steps">
        <div class="step-dot done">✓</div>
        <div class="step-line filled"></div>
        <div class="step-dot done">✓</div>
        <div class="step-line filled"></div>
        <div class="step-dot done">✓</div>
    </div>
    <span class="big-icon">🎉</span>
    <h2 class="card-title" style="color:#6ee7b7;">Password Reset!</h2>
    <p class="card-sub">Your password has been successfully updated.</p>
    <div class="done-card">
        ✅ Your new password is active.<br>
        You can now sign in to your <strong><?= ucfirst($role) ?></strong> account using your new credentials.
    </div>
    <a href="login.php?role=<?= urlencode($role) ?>" class="btn" style="text-decoration:none;display:block;text-align:center;">Sign In Now ✦</a>

    <?php elseif ($step === 'reset'): ?>
    <!-- ── CREATE NEW PASSWORD ── -->
    <div class="steps">
        <div class="step-dot done">✓</div>
        <div class="step-line filled"></div>
        <div class="step-dot done">✓</div>
        <div class="step-line filled"></div>
        <div class="step-dot active">3</div>
    </div>

    <h2 class="card-title">Create New Password</h2>
    <p class="card-sub">Choose a strong password for your account.</p>

    <!-- Timer -->
    <div style="text-align:center;margin-bottom:20px;">
        <div class="timer-badge" id="timer-badge">
            ⏱ Link expires in: <strong id="countdown"><?= htmlspecialchars($timeLeft) ?></strong>
        </div>
    </div>

    <!-- User info -->
    <?php if ($user): ?>
    <div class="user-bar">
        <div class="user-avatar"><?= strtoupper(substr($user['first_name'],0,1)) ?></div>
        <div>
            <div class="user-info-name"><?= htmlspecialchars($user['first_name'].' '.$user['last_name']) ?></div>
            <div class="user-info-role"><?= ucfirst($role) ?> — <?= htmlspecialchars($user['email']) ?></div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" id="reset-form">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
        <input type="hidden" name="role"  value="<?= htmlspecialchars($role) ?>">

        <div class="form-group">
            <label>New Password</label>
            <div class="input-wrap">
                <input type="password" name="new_password" id="new-pw" placeholder="Min. 8 characters" required autocomplete="new-password">
                <span class="toggle-pw" onclick="toggleVisibility('new-pw', this)">👁</span>
            </div>
            <div class="strength-wrap">
                <div class="strength-bar"><div class="strength-fill" id="strength-fill"></div></div>
                <div class="strength-label" id="strength-label" style="color:transparent;">—</div>
            </div>
            <div class="req-list">
                <div class="req" id="req-len">At least 8 characters</div>
                <div class="req" id="req-upper">One uppercase letter</div>
                <div class="req" id="req-num">One number</div>
                <div class="req" id="req-match">Passwords match</div>
            </div>
        </div>

        <div class="form-group">
            <label>Confirm New Password</label>
            <div class="input-wrap">
                <input type="password" name="confirm_password" id="confirm-pw" placeholder="Repeat your new password" required autocomplete="new-password">
                <span class="toggle-pw" onclick="toggleVisibility('confirm-pw', this)">👁</span>
            </div>
        </div>

        <button type="submit" class="btn" id="submit-btn" disabled>Set New Password ✦</button>
    </form>

    <a href="forgot_password.php?role=<?= urlencode($role) ?>" class="back-link">Request a different link</a>
    <?php endif; ?>
</div>

<script>
// ── Password strength & requirements ────────────────────────
const newPw     = document.getElementById('new-pw');
const confirmPw = document.getElementById('confirm-pw');
const submitBtn = document.getElementById('submit-btn');
const fill      = document.getElementById('strength-fill');
const label     = document.getElementById('strength-label');

const levels = [
    { color: '#ef4444', text: 'Very Weak',  textColor: '#ef4444' },
    { color: '#f97316', text: 'Weak',       textColor: '#f97316' },
    { color: '#eab308', text: 'Fair',       textColor: '#eab308' },
    { color: '#10b981', text: 'Strong',     textColor: '#10b981' },
    { color: '#10b981', text: 'Very Strong',textColor: '#10b981' },
];

function checkReqs() {
    const pw  = newPw ? newPw.value : '';
    const cpw = confirmPw ? confirmPw.value : '';

    const hasLen   = pw.length >= 8;
    const hasUpper = /[A-Z]/.test(pw);
    const hasNum   = /[0-9]/.test(pw);
    const matches  = pw === cpw && pw.length > 0;

    setReq('req-len',   hasLen);
    setReq('req-upper', hasUpper);
    setReq('req-num',   hasNum);
    setReq('req-match', matches);

    // Strength
    let score = 0;
    if (hasLen)   score++;
    if (hasUpper) score++;
    if (hasNum)   score++;
    if (/[^A-Za-z0-9]/.test(pw)) score++;
    if (pw.length >= 12) score++;

    const idx = Math.min(score, 4);
    if (fill && pw.length > 0) {
        fill.style.width   = ((score / 4) * 100) + '%';
        fill.style.background = levels[idx].color;
        label.textContent  = levels[idx].text;
        label.style.color  = levels[idx].textColor;
    } else if (fill) {
        fill.style.width = '0%';
        label.style.color = 'transparent';
    }

    if (submitBtn) submitBtn.disabled = !(hasLen && hasUpper && hasNum && matches);
}

function setReq(id, met) {
    const el = document.getElementById(id);
    if (el) el.classList.toggle('met', met);
}

if (newPw)     newPw.addEventListener('input', checkReqs);
if (confirmPw) confirmPw.addEventListener('input', checkReqs);

// ── Toggle password visibility ───────────────────────────────
function toggleVisibility(inputId, btn) {
    const inp = document.getElementById(inputId);
    if (!inp) return;
    if (inp.type === 'password') { inp.type = 'text';     btn.style.opacity = '1'; }
    else                         { inp.type = 'password'; btn.style.opacity = '0.5'; }
}

// ── Countdown timer ──────────────────────────────────────────
const expiry = <?= $reset ? strtotime($reset['expires_at']) * 1000 : 0 ?>;
function updateCountdown() {
    const badge = document.getElementById('timer-badge');
    const el    = document.getElementById('countdown');
    if (!el || !expiry) return;
    const diff = Math.floor((expiry - Date.now()) / 1000);
    if (diff <= 0) {
        el.textContent = 'EXPIRED';
        if (badge) badge.classList.add('warning');
        if (submitBtn) submitBtn.disabled = true;
    } else {
        const m = Math.floor(diff / 60);
        const s = diff % 60;
        el.textContent = m + 'm ' + String(s).padStart(2,'0') + 's';
        if (badge) badge.classList.toggle('warning', diff < 300);
    }
}
if (expiry) { updateCountdown(); setInterval(updateCountdown, 1000); }
</script>
</body>
</html>
