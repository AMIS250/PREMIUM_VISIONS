<?php
require_once '../includes/config.php';

$role  = isset($_GET['role']) ? $_GET['role'] : 'student';
if (!in_array($role, ['student','trainer','admin'])) $role = 'student';
$error = '';

// ── Handle POST login before ANY output ──────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db         = getDB();
    $email      = sanitize($_POST['email'] ?? '');
    $password   = $_POST['password'] ?? '';
    $login_role = $_POST['role'] ?? 'student';

    if ($login_role === 'student') {
        $stmt = $db->prepare("SELECT * FROM students WHERE email = ? AND is_verified = 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!$user) {
            // Check if exists but unverified
            $stmt2 = $db->prepare("SELECT id FROM students WHERE email = ?");
            $stmt2->bind_param('s', $email);
            $stmt2->execute();
            $exists = $stmt2->get_result()->fetch_assoc();
            $error = $exists
                ? 'Your account is not verified yet. Please check your email.'
                : 'Invalid email or password.';
        } elseif (!password_verify($password, $user['password'])) {
            $error = 'Invalid email or password.';
        } else {
            $_SESSION['student_id']     = $user['id'];
            $_SESSION['student_name']   = $user['first_name'];
            $_SESSION['student_course'] = $user['course_id'];
            session_write_close();
            header('Location: ' . SITE_URL . '/student/dashboard.php');
            exit;
        }

    } elseif ($login_role === 'trainer') {
        $stmt = $db->prepare("SELECT * FROM trainers WHERE email = ? AND is_verified = 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!$user) {
            $stmt2 = $db->prepare("SELECT id FROM trainers WHERE email = ?");
            $stmt2->bind_param('s', $email);
            $stmt2->execute();
            $exists = $stmt2->get_result()->fetch_assoc();
            $error = $exists
                ? 'Your trainer account is not verified yet. Please check your email.'
                : 'Invalid email or password.';
        } elseif (!password_verify($password, $user['password'])) {
            $error = 'Invalid email or password.';
        } else {
            $_SESSION['trainer_id']     = $user['id'];
            $_SESSION['trainer_name']   = $user['first_name'];
            $_SESSION['trainer_course'] = $user['course_id'];
            session_write_close();
            header('Location: ' . SITE_URL . '/trainer/dashboard.php');
            exit;
        }

    } elseif ($login_role === 'admin') {
        // Hardcoded admin credentials (always authoritative)
        $ADMIN_EMAIL = 'udahemukaamiel@gmail.com';
        $ADMIN_PASS  = 'Amiel@7777';
        $ADMIN_NAME  = 'System Admin';

        if ($email === $ADMIN_EMAIL && $password === $ADMIN_PASS) {
            // Credentials match - upsert admin row with fresh correct hash
            $newHash = password_hash($ADMIN_PASS, PASSWORD_BCRYPT, ['cost' => 10]);
            $upsert = $db->prepare(
                "INSERT INTO admins (email, password, name) VALUES (?,?,?)
                 ON DUPLICATE KEY UPDATE password=VALUES(password), name=VALUES(name)"
            );
            $upsert->bind_param('sss', $ADMIN_EMAIL, $newHash, $ADMIN_NAME);
            $upsert->execute();

            // Get the admin row
            $stmt = $db->prepare("SELECT * FROM admins WHERE email = ?");
            $stmt->bind_param('s', $ADMIN_EMAIL);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();

            $_SESSION['admin_id']   = $user['id'] ?? 1;
            $_SESSION['admin_name'] = $user['name'] ?? $ADMIN_NAME;
            session_write_close();
            header('Location: ' . SITE_URL . '/admin/dashboard.php');
            exit;
        }
        $error = 'Invalid admin credentials. Use: ' . $ADMIN_EMAIL . ' / ' . $ADMIN_PASS;
    }
    // Keep role in sync with what was submitted
    $role = $login_role;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Sign In — Aspire Visions LMS</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;600;700&family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--navy:#0a1628;--navy-mid:#0f2040;--navy-light:#1a3a5c;--gold:#c9a96e;--gold-light:#e8c87a;--white:#ffffff;--text-muted:#94a3b8;--border:rgba(201,169,110,0.2);}
*{margin:0;padding:0;box-sizing:border-box;}
body{background:var(--navy);font-family:'Montserrat',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;}
.bg{position:fixed;inset:0;z-index:0;background:radial-gradient(ellipse at 30% 30%,#1a3a5c 0%,transparent 50%),radial-gradient(ellipse at 70% 70%,#0d2035 0%,transparent 50%),var(--navy);}
.grid{position:fixed;inset:0;z-index:1;background-image:linear-gradient(rgba(201,169,110,0.04) 1px,transparent 1px),linear-gradient(90deg,rgba(201,169,110,0.04) 1px,transparent 1px);background-size:60px 60px;}
.container{position:relative;z-index:10;display:grid;grid-template-columns:1fr 1fr;width:900px;max-width:95vw;min-height:580px;border-radius:24px;overflow:hidden;box-shadow:0 40px 100px rgba(0,0,0,0.5);border:1px solid var(--border);}
.left{background:linear-gradient(145deg,#0a1f3d,#0f2a50);padding:60px 50px;display:flex;flex-direction:column;justify-content:center;position:relative;overflow:hidden;}
.left::before{content:'';position:absolute;bottom:-80px;right:-80px;width:300px;height:300px;background:radial-gradient(circle,rgba(201,169,110,0.15),transparent 70%);border-radius:50%;}
.logo-area{position:relative;z-index:2;}
.emblem{width:72px;height:72px;background:linear-gradient(135deg,var(--gold),var(--gold-light));border-radius:18px;display:flex;align-items:center;justify-content:center;font-family:'Cormorant Garamond',serif;font-size:30px;font-weight:700;color:var(--navy);margin-bottom:32px;box-shadow:0 8px 30px rgba(201,169,110,0.4);}
.left h2{font-family:'Cormorant Garamond',serif;font-size:38px;font-weight:300;color:var(--white);line-height:1.2;margin-bottom:16px;}
.left h2 strong{color:var(--gold);font-weight:600;}
.left p{color:var(--text-muted);font-size:14px;line-height:1.7;margin-bottom:40px;}
.role-badges{display:flex;flex-direction:column;gap:12px;}
.role-badge{display:flex;align-items:center;gap:12px;padding:12px 16px;border-radius:10px;border:1px solid var(--border);font-size:13px;color:var(--text-muted);cursor:pointer;background:rgba(255,255,255,0.02);transition:all 0.3s;}
.role-badge.active,.role-badge:hover{border-color:var(--gold);background:rgba(201,169,110,0.1);color:var(--white);}
.role-badge span:first-child{font-size:20px;}
.right{background:rgba(255,255,255,0.03);backdrop-filter:blur(20px);padding:60px 50px;display:flex;flex-direction:column;justify-content:center;}
.form-header{margin-bottom:36px;}
.form-header h3{font-family:'Cormorant Garamond',serif;font-size:28px;color:var(--white);margin-bottom:6px;}
.form-header p{color:var(--text-muted);font-size:13px;}
.form-group{margin-bottom:20px;}
.form-group label{display:block;font-size:11px;font-weight:600;letter-spacing:1.5px;text-transform:uppercase;color:var(--gold);margin-bottom:8px;}
.form-group input{width:100%;padding:14px 18px;background:rgba(255,255,255,0.05);border:1px solid var(--border);border-radius:10px;color:var(--white);font-size:14px;font-family:'Montserrat',sans-serif;transition:all 0.3s;outline:none;}
.form-group input:focus{border-color:var(--gold);background:rgba(201,169,110,0.05);}
.form-group input::placeholder{color:rgba(255,255,255,0.2);}
.btn-login{width:100%;padding:16px;background:linear-gradient(135deg,var(--gold),var(--gold-light));color:var(--navy);font-size:13px;font-weight:700;letter-spacing:2px;text-transform:uppercase;border:none;border-radius:10px;cursor:pointer;transition:all 0.3s;font-family:'Montserrat',sans-serif;}
.btn-login:hover{transform:translateY(-2px);box-shadow:0 8px 30px rgba(201,169,110,0.4);}
.form-footer{margin-top:24px;text-align:center;font-size:13px;color:var(--text-muted);}
.form-footer a{color:var(--gold);text-decoration:none;}
.alert-error{padding:14px 18px;border-radius:10px;margin-bottom:20px;font-size:13px;background:rgba(239,68,68,0.15);border:1px solid rgba(239,68,68,0.3);color:#fca5a5;}
@media(max-width:768px){.container{grid-template-columns:1fr}.left{display:none}.right{padding:40px 30px;}}
</style>
</head>
<body>
<div class="bg"></div>
<div class="grid"></div>

<div class="container">
    <!-- LEFT PANEL -->
    <div class="left">
        <div class="logo-area">
            <div class="emblem">AV</div>
            <h2>Welcome<br>back to<br><strong>Aspire Visions</strong></h2>
            <p>Sign in to access your personalized learning portal and continue your journey.</p>
            <div class="role-badges">
                <div class="role-badge <?= $role==='student'?'active':'' ?>" onclick="switchRole('student')">
                    <span>🎓</span><span>Student Portal</span>
                </div>
                <div class="role-badge <?= $role==='trainer'?'active':'' ?>" onclick="switchRole('trainer')">
                    <span>📚</span><span>Trainer Portal</span>
                </div>
                <div class="role-badge <?= $role==='admin'?'active':'' ?>" onclick="switchRole('admin')">
                    <span>⚙️</span><span>Admin Portal</span>
                </div>
            </div>
        </div>
    </div>

    <!-- RIGHT PANEL -->
    <div class="right">
        <div class="form-header">
            <h3 id="form-title"><?= ucfirst($role) ?> Sign In</h3>
            <p id="form-sub">Enter your credentials to access your <?= ucfirst($role) ?> portal</p>
        </div>

        <?php if ($error): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php?role=<?= $role ?>">
            <input type="hidden" name="role" id="role-input" value="<?= $role ?>">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" placeholder="your@email.com" required autocomplete="email"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="••••••••" required autocomplete="current-password">
            </div>
            <div style="text-align:right;margin-top:-12px;margin-bottom:20px;">
                <a href="forgot_password.php?role=<?= $role ?>" style="font-size:12px;color:var(--gold);text-decoration:none;opacity:0.85;transition:opacity 0.2s;" onmouseover="this.style.opacity=1" onmouseout="this.style.opacity=0.85">Forgot Password?</a>
            </div>
            <button type="submit" class="btn-login">Sign In ✦</button>
        </form>

        <div class="form-footer" id="reg-links">
            <?php if ($role === 'student'): ?>
                Don't have an account? <a href="register_student.php">Register as Student</a><br><br>
            <?php elseif ($role === 'trainer'): ?>
                Don't have an account? <a href="register_trainer.php">Register as Trainer</a><br><br>
            <?php endif; ?>
            <a href="../index.php">← Back to Home</a>
        </div>
    </div>
</div>

<script>
function switchRole(role) {
    document.getElementById('role-input').value = role;
    document.querySelectorAll('.role-badge').forEach(b => b.classList.remove('active'));
    event.currentTarget.classList.add('active');
    const cap = role.charAt(0).toUpperCase() + role.slice(1);
    document.getElementById('form-title').textContent = cap + ' Sign In';
    document.getElementById('form-sub').textContent   = 'Enter your credentials to access your ' + cap + ' portal';
    const links = {
        student: 'Don\'t have an account? <a href="register_student.php">Register as Student</a><br><br><a href="../index.php">← Back to Home</a>',
        trainer: 'Don\'t have an account? <a href="register_trainer.php">Register as Trainer</a><br><br><a href="../index.php">← Back to Home</a>',
        admin:   '<a href="../index.php">← Back to Home</a>'
    };
    document.getElementById('reg-links').innerHTML = links[role];
    window.history.replaceState({}, '', '?role=' + role);
}
</script>
</body>
</html>
