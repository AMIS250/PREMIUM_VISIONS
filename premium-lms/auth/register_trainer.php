<?php
require_once '../includes/config.php';
ob_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Trainer Registration — Aspire Visions LMS</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;600;700&family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--navy:#0a1628;--gold:#c9a96e;--gold-light:#e8c87a;--white:#ffffff;--text-muted:#94a3b8;--border:rgba(201,169,110,0.2);}
*{margin:0;padding:0;box-sizing:border-box;}
body{background:var(--navy);font-family:'Montserrat',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:40px 20px;}
.bg{position:fixed;inset:0;z-index:0;background:radial-gradient(ellipse at 20% 20%,#1a3a5c 0%,transparent 50%),radial-gradient(ellipse at 80% 80%,#0d2035 0%,transparent 50%),var(--navy);}
.grid{position:fixed;inset:0;z-index:1;background-image:linear-gradient(rgba(201,169,110,0.04) 1px,transparent 1px),linear-gradient(90deg,rgba(201,169,110,0.04) 1px,transparent 1px);background-size:60px 60px;}
.card{position:relative;z-index:10;background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:24px;padding:56px;width:100%;max-width:640px;backdrop-filter:blur(20px);box-shadow:0 40px 100px rgba(0,0,0,0.4);}
.card-header{text-align:center;margin-bottom:40px;}
.emblem{width:64px;height:64px;background:linear-gradient(135deg,var(--gold),var(--gold-light));border-radius:16px;display:flex;align-items:center;justify-content:center;font-family:'Cormorant Garamond',serif;font-size:26px;font-weight:700;color:var(--navy);margin:0 auto 20px;box-shadow:0 8px 30px rgba(201,169,110,0.4);}
.card-header h2{font-family:'Cormorant Garamond',serif;font-size:32px;color:var(--white);margin-bottom:6px;}
.card-header p{color:var(--text-muted);font-size:13px;}
.divider{height:1px;background:linear-gradient(90deg,transparent,var(--gold),transparent);margin:0 0 32px;}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:20px;}
.form-group{margin-bottom:20px;}
.form-group label{display:block;font-size:11px;font-weight:600;letter-spacing:1.5px;text-transform:uppercase;color:var(--gold);margin-bottom:8px;}
.form-group input,.form-group select{width:100%;padding:14px 18px;background:rgba(255,255,255,0.05);border:1px solid var(--border);border-radius:10px;color:var(--white);font-size:14px;font-family:'Montserrat',sans-serif;transition:all 0.3s;outline:none;}
.form-group select option{background:#0f2040;color:var(--white);}
.form-group input:focus,.form-group select:focus{border-color:var(--gold);background:rgba(201,169,110,0.05);}
.form-group input::placeholder{color:rgba(255,255,255,0.2);}
.code-note{font-size:11px;color:var(--text-muted);margin-top:6px;}
.checkbox-group{display:flex;align-items:flex-start;gap:12px;margin-bottom:24px;}
.checkbox-group input[type=checkbox]{width:18px;height:18px;accent-color:var(--gold);margin-top:2px;flex-shrink:0;}
.checkbox-group label{font-size:13px;color:var(--text-muted);line-height:1.6;}
.checkbox-group label a{color:var(--gold);text-decoration:none;}
.btn{width:100%;padding:16px;background:linear-gradient(135deg,var(--gold),var(--gold-light));color:var(--navy);font-size:13px;font-weight:700;letter-spacing:2px;text-transform:uppercase;border:none;border-radius:10px;cursor:pointer;transition:all 0.3s;font-family:'Montserrat',sans-serif;}
.btn:hover{transform:translateY(-2px);box-shadow:0 8px 30px rgba(201,169,110,0.4);}
.form-footer{margin-top:24px;text-align:center;font-size:13px;color:var(--text-muted);}
.form-footer a{color:var(--gold);text-decoration:none;}
.alert{padding:14px 18px;border-radius:10px;margin-bottom:24px;font-size:13px;}
.alert.error{background:rgba(239,68,68,0.15);border:1px solid rgba(239,68,68,0.3);color:#fca5a5;}
.alert.success{background:rgba(16,185,129,0.15);border:1px solid rgba(16,185,129,0.3);color:#6ee7b7;}
@media(max-width:640px){.form-row{grid-template-columns:1fr;}.card{padding:36px 24px;}}
</style>
</head>
<body>
<?php
require_once '../includes/mailer.php';

$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    $first  = sanitize($_POST['first_name'] ?? '');
    $last   = sanitize($_POST['last_name'] ?? '');
    $email  = sanitize($_POST['email'] ?? '');
    $phone  = sanitize($_POST['phone'] ?? '');
    $course_id = (int)($_POST['course_id'] ?? 0);
    $code   = sanitize($_POST['signup_code'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $terms    = isset($_POST['terms']);

    if (!$first || !$last || !$email || !$course_id || !$code || !$password) {
        $error = 'All required fields must be filled.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif (!$terms) {
        $error = 'You must accept the Terms & Conditions.';
    } else {
        // Validate signup code
        $stmt = $db->prepare("SELECT * FROM trainer_codes WHERE code = ? AND is_used = 0");
        $stmt->bind_param('s', $code);
        $stmt->execute();
        $validCode = $stmt->get_result()->fetch_assoc();

        if (!$validCode) {
            $error = 'Invalid or already used signup code. Please contact the administrator.';
        } else {
            // Check email
            $stmt = $db->prepare("SELECT id FROM trainers WHERE email = ?");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $error = 'An account with this email already exists.';
            } else {
                $hashed  = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                $token   = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+24 hours'));

                $stmt = $db->prepare("INSERT INTO trainers (first_name,last_name,email,phone,password,course_id,signup_code,verification_token,token_expires) VALUES (?,?,?,?,?,?,?,?,?)");
                $stmt->bind_param('sssssisss', $first, $last, $email, $phone, $hashed, $course_id, $code, $token, $expires);

                if ($stmt->execute()) {
                    $trainer_id = $db->insert_id;
                    // Mark code as used
                    $stmt2 = $db->prepare("UPDATE trainer_codes SET is_used=1, used_by=? WHERE code=?");
                    $stmt2->bind_param('is', $trainer_id, $code);
                    $stmt2->execute();

                    $verifyLink = SITE_URL . '/auth/verify.php?token=' . $token . '&role=trainer';
                    $body = getVerificationEmailTemplate($first . ' ' . $last, $verifyLink, 'trainer');
                    $sent = sendEmail($email, $first . ' ' . $last, 'Verify Your Aspire Visions Trainer Account', $body);
                    $success = $sent
                        ? 'Trainer account created! Please verify your email to activate your account.'
                        : 'Registration successful! Email delivery failed — contact admin.';
                } else {
                    $error = 'Registration failed. Please try again.';
                }
            }
        }
    }
}

$db = getDB();
$courses = $db->query("SELECT id,name FROM courses ORDER BY name")->fetch_all(MYSQLI_ASSOC);
?>
<div class="bg"></div><div class="grid"></div>
<div class="card">
    <div class="card-header">
        <div class="emblem">AV</div>
        <h2>Trainer Registration</h2>
        <p>Join as an expert trainer — a valid signup code is required</p>
    </div>
    <div class="divider"></div>

    <?php if ($error): ?><div class="alert error"><?= $error ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert success"><?= $success ?></div><?php endif; ?>

    <?php if (!$success): ?>
    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label>First Name</label>
                <input type="text" name="first_name" placeholder="Jane" required value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Last Name</label>
                <input type="text" name="last_name" placeholder="Smith" required value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>">
            </div>
        </div>
        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" placeholder="trainer@example.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Phone Number <span style="color:var(--text-muted)">(optional)</span></label>
            <input type="tel" name="phone" placeholder="+1 234 567 8900" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Course You Will Teach</label>
            <select name="course_id" required>
                <option value="">— Select your course —</option>
                <?php foreach ($courses as $c): ?>
                <option value="<?= $c['id'] ?>" <?= (isset($_POST['course_id']) && $_POST['course_id'] == $c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Admin Signup Code ✦</label>
            <input type="text" name="signup_code" placeholder="Enter your trainer code" required>
            <div class="code-note">This code is provided by the system administrator. Without it, registration is not possible.</div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Min. 8 characters" required>
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" placeholder="Repeat password" required>
            </div>
        </div>
        <div class="checkbox-group">
            <input type="checkbox" name="terms" id="terms">
            <label for="terms">I agree to the <a href="#">Terms &amp; Conditions</a> and <a href="#">Privacy Policy</a> of Aspire Visions Training Center.</label>
        </div>
        <button type="submit" class="btn">Register as Trainer ✦</button>
    </form>
    <?php endif; ?>

    <div class="form-footer">
        Already have an account? <a href="login.php?role=trainer">Sign In</a><br><br>
        <a href="../index.php">← Back to Home</a>
    </div>
</div>
</body>
</html>
<?php ob_end_flush(); ?>
