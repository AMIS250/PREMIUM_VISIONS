<?php
/**
 * Email sender for Aspire Visions LMS
 * Uses PHP's native socket-based SMTP to send via Gmail
 * No external library dependency required
 */

function sendEmail($toEmail, $toName, $subject, $htmlBody) {
    $smtpHost    = 'smtp.gmail.com';
    $smtpPort    = 587;
    $smtpUser    = MAIL_FROM;
    $smtpPass    = MAIL_PASSWORD;
    $fromEmail   = MAIL_FROM;
    $fromName    = MAIL_FROM_NAME;

    try {
        // Connect to SMTP server
        $socket = @fsockopen($smtpHost, $smtpPort, $errno, $errstr, 15);
        if (!$socket) {
            error_log("SMTP connect failed: $errstr ($errno)");
            return false;
        }
        stream_set_timeout($socket, 15);

        // Helper: read SMTP response
        $read = function() use ($socket) {
            $resp = '';
            while ($line = fgets($socket, 512)) {
                $resp .= $line;
                if (substr($line, 3, 1) === ' ') break;
            }
            return $resp;
        };

        // Helper: send command and check expected code
        $cmd = function($command, $expect) use ($socket, $read) {
            if ($command) fwrite($socket, $command . "\r\n");
            $resp = $read();
            $code = (int)substr($resp, 0, 3);
            if ($code !== $expect) {
                error_log("SMTP error - Expected $expect got $code: $resp");
                return false;
            }
            return $resp;
        };

        // SMTP Handshake
        $read(); // greeting 220
        if (!$cmd("EHLO localhost", 250))         { fclose($socket); return false; }
        if (!$cmd("STARTTLS", 220))               { fclose($socket); return false; }

        // Upgrade to TLS
        stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);

        if (!$cmd("EHLO localhost", 250))         { fclose($socket); return false; }
        if (!$cmd("AUTH LOGIN", 334))             { fclose($socket); return false; }
        if (!$cmd(base64_encode($smtpUser), 334)) { fclose($socket); return false; }
        if (!$cmd(base64_encode($smtpPass), 235)) { fclose($socket); return false; }

        // Envelope
        if (!$cmd("MAIL FROM:<$fromEmail>", 250)) { fclose($socket); return false; }
        if (!$cmd("RCPT TO:<$toEmail>", 250))     { fclose($socket); return false; }
        if (!$cmd("DATA", 354))                   { fclose($socket); return false; }

        // Build message
        $boundary = md5(uniqid(time()));
        $toNameEncoded = '=?UTF-8?B?' . base64_encode($toName) . '?=';
        $subjEncoded   = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $msgId         = '<' . time() . '.' . md5($toEmail) . '@aspirevisions.lms>';
        $date          = date('r');
        $plainText     = wordwrap(strip_tags(str_replace(['<br>','<br/>','<br />','</p>','</div>'], "\n", $htmlBody)), 75);

        $headers  = "Date: $date\r\n";
        $headers .= "Message-ID: $msgId\r\n";
        $headers .= "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <$fromEmail>\r\n";
        $headers .= "To: $toNameEncoded <$toEmail>\r\n";
        $headers .= "Subject: $subjEncoded\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: multipart/alternative; boundary=\"$boundary\"\r\n";
        $headers .= "X-Mailer: Aspire Visions LMS\r\n";

        $body  = "--$boundary\r\n";
        $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $body .= chunk_split(base64_encode($plainText)) . "\r\n";
        $body .= "--$boundary\r\n";
        $body .= "Content-Type: text/html; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $body .= chunk_split(base64_encode($htmlBody)) . "\r\n";
        $body .= "--$boundary--\r\n";

        // Dot-stuff and send
        $message = $headers . "\r\n" . $body;
        $message = str_replace("\n.", "\n..", $message);
        fwrite($socket, $message . "\r\n.\r\n");
        $resp = $read();
        $code = (int)substr($resp, 0, 3);

        $cmd("QUIT", 221);
        fclose($socket);

        if ($code === 250) {
            return true;
        } else {
            error_log("SMTP DATA failed: $resp");
            return false;
        }

    } catch (\Exception $e) {
        error_log("Mail exception: " . $e->getMessage());
        return false;
    }
}

function getVerificationEmailTemplate($name, $verifyLink, $role) {
    return '<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
  body{font-family:Georgia,serif;background:#f0f4f8;margin:0;padding:20px;}
  .wrap{max-width:600px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.1);}
  .hdr{background:linear-gradient(135deg,#0a1628,#1a3a5c);padding:40px;text-align:center;}
  .hdr h1{color:#c9a96e;font-size:26px;margin:0;letter-spacing:3px;}
  .hdr p{color:#94a3b8;margin:8px 0 0;font-size:13px;}
  .line{height:3px;background:linear-gradient(90deg,transparent,#c9a96e,transparent);}
  .bdy{padding:40px;}
  .bdy h2{color:#0a1628;font-size:22px;margin-bottom:14px;}
  .bdy p{color:#4a5568;line-height:1.7;font-size:15px;margin-bottom:14px;}
  .btn{display:inline-block;margin:20px 0;padding:16px 40px;background:#c9a96e;color:#0a1628;text-decoration:none;border-radius:8px;font-weight:bold;font-size:15px;}
  .note{font-size:12px;color:#94a3b8;margin-top:16px;}
  .ftr{background:#f8fafc;padding:20px;text-align:center;border-top:1px solid #e2e8f0;font-size:12px;color:#94a3b8;}
</style>
</head>
<body>
<div class="wrap">
  <div class="hdr">
    <h1>ASPIRE VISIONS</h1>
    <p>Training Center — Premium Learning Platform</p>
  </div>
  <div class="line"></div>
  <div class="bdy">
    <h2>Welcome, ' . htmlspecialchars($name) . '!</h2>
    <p>Thank you for registering as a <strong>' . ucfirst($role) . '</strong> on the Aspire Visions Learning Management System.</p>
    <p>Click the button below to verify your email and activate your account.</p>
    <div style="text-align:center;">
      <a href="' . $verifyLink . '" class="btn">VERIFY MY ACCOUNT</a>
    </div>
    <p class="note">This link expires in <strong>24 hours</strong>. If you did not create this account, ignore this email.</p>
  </div>
  <div class="ftr">
    <p>&copy; ' . date('Y') . ' Aspire Visions Training Center &mdash; aspirevisionstrainingcenter@gmail.com</p>
  </div>
</div>
</body>
</html>';
}

function getPasswordResetEmailTemplate($name, $resetLink, $role, $expiryMinutes = 30) {
    return '<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
  body{font-family:Georgia,serif;background:#f0f4f8;margin:0;padding:20px;}
  .wrap{max-width:600px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.1);}
  .hdr{background:linear-gradient(135deg,#0a1628,#1a3a5c);padding:40px;text-align:center;}
  .hdr h1{color:#c9a96e;font-size:24px;margin:0;letter-spacing:3px;}
  .hdr p{color:#94a3b8;margin:8px 0 0;font-size:13px;}
  .line{height:3px;background:linear-gradient(90deg,transparent,#c9a96e,transparent);}
  .bdy{padding:40px;}
  .bdy h2{color:#0a1628;font-size:22px;margin-bottom:10px;}
  .bdy p{color:#4a5568;line-height:1.7;font-size:15px;margin-bottom:14px;}
  .btn{display:inline-block;margin:20px 0;padding:16px 44px;background:#c9a96e;color:#0a1628;text-decoration:none;border-radius:8px;font-weight:bold;font-size:15px;}
  .warn{background:#fef3cd;border:1px solid #fbbf24;border-radius:8px;padding:14px 18px;font-size:13px;color:#92400e;margin-top:16px;}
  .ftr{background:#f8fafc;padding:20px;text-align:center;border-top:1px solid #e2e8f0;font-size:12px;color:#94a3b8;}
</style>
</head>
<body>
<div class="wrap">
  <div class="hdr">
    <h1>ASPIRE VISIONS</h1>
    <p>Training Center — Password Recovery</p>
  </div>
  <div class="line"></div>
  <div class="bdy">
    <h2>Reset Your Password</h2>
    <p>Hello <strong>' . htmlspecialchars($name) . '</strong>,</p>
    <p>We received a request to reset the password for your <strong>' . ucfirst($role) . '</strong> account. Click the button below to create a new password.</p>
    <div style="text-align:center;">
      <a href="' . $resetLink . '" class="btn">Reset My Password</a>
    </div>
    <div class="warn">
      ⏱ This link expires in <strong>' . $expiryMinutes . ' minutes</strong>. If you did not request a password reset, please ignore this email — your account remains secure.
    </div>
  </div>
  <div class="ftr">
    <p>&copy; ' . date('Y') . ' Aspire Visions Training Center &mdash; aspirevisionstrainingcenter@gmail.com</p>
  </div>
</div>
</body>
</html>';
}
