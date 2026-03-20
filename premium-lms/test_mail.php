<?php
/**
 * EMAIL TEST UTILITY
 * Visit: http://localhost/premium-lms/test_mail.php
 * DELETE after testing.
 */
require_once 'includes/config.php';
require_once 'includes/mailer.php';

$result = false;
$error_detail = '';

if (isset($_POST['send'])) {
    $to = trim($_POST['to'] ?? '');
    if ($to) {
        // Enable socket error display temporarily
        $old = ini_get('display_errors');
        ini_set('display_errors', 1);
        
        ob_start();
        $result = sendEmail($to, 'Test User', 'Aspire Visions — Email Test', '
        <h2 style="color:#0a1628">✅ Email is working!</h2>
        <p>This is a test email from your Aspire Visions LMS installation.</p>
        <p>Gmail SMTP is configured correctly.</p>');
        $error_detail = ob_get_clean();
        
        ini_set('display_errors', $old);
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Mail Test — Aspire Visions</title>
<style>
body{font-family:Arial,sans-serif;background:#0a1628;color:#fff;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;}
.box{background:rgba(255,255,255,0.05);border:1px solid rgba(201,169,110,0.3);border-radius:16px;padding:40px;max-width:500px;width:90%;}
h2{color:#c9a96e;margin-bottom:8px;}
p{color:#94a3b8;font-size:14px;margin-bottom:24px;}
input[type=email]{width:100%;padding:12px 16px;border-radius:8px;border:1px solid rgba(201,169,110,0.3);background:rgba(255,255,255,0.05);color:#fff;font-size:14px;margin-bottom:16px;box-sizing:border-box;}
button{width:100%;padding:14px;background:linear-gradient(135deg,#c9a96e,#e8c87a);color:#0a1628;font-size:14px;font-weight:700;border:none;border-radius:8px;cursor:pointer;}
.ok{background:rgba(16,185,129,0.15);border:1px solid rgba(16,185,129,0.3);color:#6ee7b7;padding:14px;border-radius:8px;margin-bottom:16px;}
.err{background:rgba(239,68,68,0.15);border:1px solid rgba(239,68,68,0.3);color:#fca5a5;padding:14px;border-radius:8px;margin-bottom:16px;}
.info{font-size:12px;color:#64748b;margin-top:16px;}
a{color:#c9a96e;}
</style>
</head>
<body>
<div class="box">
    <h2>📧 Email Test</h2>
    <p>Test your Gmail SMTP configuration. Enter any email address to receive a test message.</p>

    <?php if (isset($_POST['send'])): ?>
        <?php if ($result): ?>
        <div class="ok">✅ <strong>Email sent successfully!</strong> Check your inbox (and spam folder).</div>
        <?php else: ?>
        <div class="err">
            ❌ <strong>Email failed.</strong> Check the error log in XAMPP (<code>C:\xampp\php\logs\php_error_log</code>).<br><br>
            Common fixes:<br>
            • Gmail App Password must be 16 chars with spaces<br>
            • Allow less secure apps or use App Password<br>
            • Check <code>allow_url_fopen</code> is On in php.ini<br>
            • Check <code>extension=openssl</code> is enabled in php.ini
        </div>
        <?php endif; ?>
    <?php endif; ?>

    <form method="POST">
        <input type="email" name="to" placeholder="Enter test recipient email..." required value="<?= htmlspecialchars($_POST['to'] ?? '') ?>">
        <button type="submit" name="send">Send Test Email →</button>
    </form>

    <div class="info">
        Sending from: <strong><?= MAIL_FROM ?></strong><br>
        SMTP: smtp.gmail.com:587 (STARTTLS)<br><br>
        <a href="index.php">← Back to LMS</a> &nbsp;|&nbsp;
        <a href="fix_admin.php">Fix Admin Password</a>
    </div>
</div>
</body>
</html>
