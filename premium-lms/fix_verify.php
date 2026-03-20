<?php
/**
 * MANUAL VERIFICATION FIX
 * If a student/trainer verified but still can't log in, use this.
 * Visit: http://localhost/premium-lms/fix_verify.php
 * DELETE after use.
 */
$msg = '';
$conn = new mysqli('localhost','root','','premium_lms');
if ($conn->connect_error) { die("DB Error: " . $conn->connect_error); }

if (isset($_POST['fix'])) {
    $email = trim($_POST['email']);
    $type  = $_POST['type'];
    $table = ($type === 'trainer') ? 'trainers' : 'students';
    $result = $conn->query("UPDATE $table SET is_verified=1, verification_token=NULL, token_expires=NULL WHERE email='".mysqli_real_escape_string($conn,$email)."'");
    if ($result && $conn->affected_rows > 0) {
        $msg = "<div style='color:#6ee7b7'>✅ Account for <strong>$email</strong> is now verified. You can log in.</div>";
    } elseif ($conn->affected_rows === 0) {
        $msg = "<div style='color:#fca5a5'>⚠️ Email not found in $table table. Check the email address.</div>";
    } else {
        $msg = "<div style='color:#fca5a5'>❌ Error: " . $conn->error . "</div>";
    }
}
?>
<!DOCTYPE html><html><head><title>Fix Verification</title>
<style>body{font-family:Arial;background:#0a1628;color:#fff;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;}
.box{background:rgba(255,255,255,0.05);border:1px solid rgba(201,169,110,0.3);border-radius:16px;padding:40px;max-width:440px;width:90%;}
h2{color:#c9a96e;margin-bottom:20px;}input,select{width:100%;padding:12px;border-radius:8px;border:1px solid rgba(201,169,110,0.3);background:rgba(255,255,255,0.05);color:#fff;font-size:14px;margin-bottom:14px;box-sizing:border-box;}
button{width:100%;padding:14px;background:#c9a96e;color:#0a1628;font-weight:700;border:none;border-radius:8px;cursor:pointer;font-size:14px;}
.msg{margin-bottom:16px;padding:12px;border-radius:8px;font-size:13px;}</style></head>
<body><div class="box">
<h2>🔧 Fix Account Verification</h2>
<p style="color:#94a3b8;font-size:13px;margin-bottom:20px;">Use this if a student or trainer verified their email but still cannot log in.</p>
<?= $msg ?>
<form method="POST">
    <input type="email" name="email" placeholder="Account email address" required>
    <select name="type"><option value="student">Student</option><option value="trainer">Trainer</option></select>
    <button type="submit" name="fix">Force Verify Account →</button>
</form>
<p style="color:#64748b;font-size:11px;margin-top:16px;">⚠️ Delete this file after use for security.</p>
<br><a href="auth/login.php" style="color:#c9a96e">← Go to Login</a>
</div></body></html>
