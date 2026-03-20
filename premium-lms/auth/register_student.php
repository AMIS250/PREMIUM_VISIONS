<?php
require_once '../includes/config.php';
ob_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Student Registration — Aspire Visions LMS</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;600;700&family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root { --navy:#0a1628;--navy-mid:#0f2040;--navy-light:#1a3a5c;--gold:#c9a96e;--gold-light:#e8c87a;--white:#ffffff;--text-muted:#94a3b8;--border:rgba(201,169,110,0.2);--error:#ef4444;--success:#10b981; }
*{margin:0;padding:0;box-sizing:border-box;}
body{background:var(--navy);font-family:'Montserrat',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:40px 20px;}
.bg{position:fixed;inset:0;z-index:0;background:radial-gradient(ellipse at 20% 20%,#1a3a5c 0%,transparent 50%),radial-gradient(ellipse at 80% 80%,#0d2035 0%,transparent 50%),var(--navy);}
.grid{position:fixed;inset:0;z-index:1;background-image:linear-gradient(rgba(201,169,110,0.04) 1px,transparent 1px),linear-gradient(90deg,rgba(201,169,110,0.04) 1px,transparent 1px);background-size:60px 60px;}
.card{position:relative;z-index:10;background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:24px;padding:56px 56px;width:100%;max-width:640px;backdrop-filter:blur(20px);box-shadow:0 40px 100px rgba(0,0,0,0.4);}
.card-header{text-align:center;margin-bottom:40px;}
.emblem{width:64px;height:64px;background:linear-gradient(135deg,var(--gold),var(--gold-light));border-radius:16px;display:flex;align-items:center;justify-content:center;font-family:'Cormorant Garamond',serif;font-size:26px;font-weight:700;color:var(--navy);margin:0 auto 20px;box-shadow:0 8px 30px rgba(201,169,110,0.4);}
.card-header h2{font-family:'Cormorant Garamond',serif;font-size:32px;font-weight:400;color:var(--white);margin-bottom:6px;}
.card-header p{color:var(--text-muted);font-size:13px;}
.divider{height:1px;background:linear-gradient(90deg,transparent,var(--gold),transparent);margin:0 0 32px;}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:20px;}
.form-group{margin-bottom:20px;}
.form-group label{display:block;font-size:11px;font-weight:600;letter-spacing:1.5px;text-transform:uppercase;color:var(--gold);margin-bottom:8px;}
.form-group input,.form-group select{width:100%;padding:14px 18px;background:rgba(255,255,255,0.05);border:1px solid var(--border);border-radius:10px;color:var(--white);font-size:14px;font-family:'Montserrat',sans-serif;transition:all 0.3s;outline:none;}
.form-group select{cursor:pointer;}
.form-group select option{background:var(--navy-mid);color:var(--white);}
.form-group input:focus,.form-group select:focus{border-color:var(--gold);background:rgba(201,169,110,0.05);}
.form-group input::placeholder{color:rgba(255,255,255,0.2);}
.checkbox-group{display:flex;align-items:flex-start;gap:12px;margin-bottom:24px;}
.checkbox-group input[type=checkbox]{width:18px;height:18px;accent-color:var(--gold);margin-top:2px;flex-shrink:0;}
.checkbox-group label{font-size:13px;color:var(--text-muted);line-height:1.6;cursor:pointer;}
.checkbox-group label a{color:var(--gold);text-decoration:none;}
.btn{width:100%;padding:16px;background:linear-gradient(135deg,var(--gold),var(--gold-light));color:var(--navy);font-size:13px;font-weight:700;letter-spacing:2px;text-transform:uppercase;border:none;border-radius:10px;cursor:pointer;transition:all 0.3s;font-family:'Montserrat',sans-serif;}
.btn:hover{transform:translateY(-2px);box-shadow:0 8px 30px rgba(201,169,110,0.4);}
.form-footer{margin-top:24px;text-align:center;font-size:13px;color:var(--text-muted);}
.form-footer a{color:var(--gold);text-decoration:none;}
.alert{padding:14px 18px;border-radius:10px;margin-bottom:24px;font-size:13px;display:none;}
.alert.error{background:rgba(239,68,68,0.15);border:1px solid rgba(239,68,68,0.3);color:#fca5a5;display:block;}
.alert.success{background:rgba(16,185,129,0.15);border:1px solid rgba(16,185,129,0.3);color:#6ee7b7;display:block;}
.strength-bar{height:4px;border-radius:2px;background:rgba(255,255,255,0.1);margin-top:8px;overflow:hidden;}
.strength-fill{height:100%;border-radius:2px;transition:all 0.3s;width:0;}
@media(max-width:640px){.form-row{grid-template-columns:1fr;}.card{padding:36px 24px;}}
</style>
</head>
<body>
<?php
require_once '../includes/mailer.php';

$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    $first = sanitize($_POST['first_name'] ?? '');
    $last  = sanitize($_POST['last_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $dob   = sanitize($_POST['dob'] ?? '');
    $course_id = (int)($_POST['course_id'] ?? 0);
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';
    $terms     = isset($_POST['terms']);

    if (!$first || !$last || !$email || !$dob || !$course_id || !$password) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif (!$terms) {
        $error = 'You must accept the Terms & Conditions.';
    } else {
        // Check email exists
        $stmt = $db->prepare("SELECT id FROM students WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = 'An account with this email already exists.';
        } else {
            $hashed = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $token  = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+24 hours'));

            $stmt = $db->prepare("INSERT INTO students (first_name,last_name,email,date_of_birth,password,course_id,verification_token,token_expires) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->bind_param('sssssiss', $first, $last, $email, $dob, $hashed, $course_id, $token, $expires);

            if ($stmt->execute()) {
                $verifyLink = SITE_URL . '/auth/verify.php?token=' . $token . '&role=student';
                $body = getVerificationEmailTemplate($first . ' ' . $last, $verifyLink, 'student');
                $sent = sendEmail($email, $first . ' ' . $last, 'Verify Your Aspire Visions Account', $body);
                $success = $sent
                    ? 'Registration successful! Please check your email to verify your account.'
                    : 'Registration successful! Email sending failed — contact support.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}

$db = getDB();
$courses = $db->query("SELECT id, name FROM courses ORDER BY name")->fetch_all(MYSQLI_ASSOC);
?>
<div class="bg"></div><div class="grid"></div>
<div class="card">
    <div class="card-header">
        <div class="emblem">AV</div>
        <h2>Student Registration</h2>
        <p>Create your account to begin your learning journey</p>
    </div>
    <div class="divider"></div>

    <?php if ($error): ?><div class="alert error"><?= $error ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert success"><?= $success ?></div><?php endif; ?>

    <?php if (!$success): ?>
    <form method="POST" id="reg-form">
        <div class="form-row">
            <div class="form-group">
                <label>First Name</label>
                <input type="text" name="first_name" placeholder="John" required value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Last Name</label>
                <input type="text" name="last_name" placeholder="Doe" required value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>">
            </div>
        </div>
        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" placeholder="john@example.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Date of Birth</label>
            <input type="date" name="dob" required value="<?= htmlspecialchars($_POST['dob'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Select Course</label>
            <select name="course_id" required>
                <option value="">— Choose your course —</option>
                <?php foreach ($courses as $c): ?>
                <option value="<?= $c['id'] ?>" <?= (isset($_POST['course_id']) && $_POST['course_id'] == $c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" id="password" placeholder="Min. 8 characters" required>
            <div class="strength-bar"><div class="strength-fill" id="strength-fill"></div></div>
        </div>
        <div class="form-group">
            <label>Confirm Password</label>
            <input type="password" name="confirm_password" placeholder="Repeat password" required>
        </div>
        <div class="checkbox-group">
            <input type="checkbox" name="terms" id="terms">
            <label for="terms">I agree to the <a href="#">Terms &amp; Conditions</a> and <a href="#">Privacy Policy</a> of Aspire Visions Training Center.</label>
        </div>
        <button type="submit" class="btn">Create My Account ✦</button>
    </form>
    <?php endif; ?>

    <div class="form-footer">
        Already have an account? <a href="login.php?role=student">Sign In</a><br><br>
        <a href="../index.php">← Back to Home</a>
    </div>
</div>

<script>
const pwd = document.getElementById('password');
const fill = document.getElementById('strength-fill');
const colors = ['#ef4444','#f97316','#eab308','#10b981','#10b981'];
const labels = ['Very Weak','Weak','Fair','Strong','Very Strong'];

pwd && pwd.addEventListener('input', function() {
    let s = 0, v = this.value;
    if (v.length >= 8) s++;
    if (/[A-Z]/.test(v)) s++;
    if (/[0-9]/.test(v)) s++;
    if (/[^A-Za-z0-9]/.test(v)) s++;
    fill.style.width = (s * 25) + '%';
    fill.style.background = colors[s] || '#ef4444';
});
</script>
</body>
</html>
<?php ob_end_flush(); ?>
