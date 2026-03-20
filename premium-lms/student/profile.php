<?php
require_once '../includes/config.php';
include 'header.php';
$student_id = $_SESSION['student_id'];
$success = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first = sanitize($_POST['first_name'] ?? '');
    $last  = sanitize($_POST['last_name'] ?? '');
    $new_pw  = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($first && $last) {
        $stmt = $db->prepare("UPDATE students SET first_name=?, last_name=? WHERE id=?");
        $stmt->bind_param('ssi', $first, $last, $student_id);
        $stmt->execute();
        $_SESSION['student_name'] = $first;
        $success = 'Profile updated!';
    }
    if ($new_pw) {
        if ($new_pw !== $confirm) {
            $error = 'Passwords do not match.';
        } elseif (strlen($new_pw) < 8) {
            $error = 'Password must be at least 8 characters.';
        } else {
            $hash = password_hash($new_pw, PASSWORD_BCRYPT, ['cost'=>12]);
            $stmt2 = $db->prepare("UPDATE students SET password=? WHERE id=?");
            $stmt2->bind_param('si', $hash, $student_id);
            $stmt2->execute();
            $success = 'Password changed successfully!';
        }
    }
    // Refresh student data
    $student = $db->query("SELECT s.*, c.name as course_name FROM students s LEFT JOIN courses c ON s.course_id=c.id WHERE s.id=$student_id")->fetch_assoc();
}
?>
<div class="section-title">My Profile</div>
<div class="section-sub">Manage your account information and security settings</div>
<?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">
    <div class="card">
        <div class="card-header"><span class="card-title">👤 Personal Info</span></div>
        <form method="POST">
            <div style="display:flex;align-items:center;gap:20px;margin-bottom:28px;padding:20px;background:linear-gradient(135deg,rgba(201,169,110,0.08),transparent);border-radius:12px;">
                <div style="width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,var(--gold),var(--gold-light));display:flex;align-items:center;justify-content:center;font-size:28px;font-weight:700;color:var(--navy);flex-shrink:0;"><?= strtoupper(substr($student['first_name'],0,1)) ?></div>
                <div>
                    <div style="font-family:'Cormorant Garamond',serif;font-size:22px;color:var(--navy);font-weight:600;"><?= htmlspecialchars($student['first_name'].' '.$student['last_name']) ?></div>
                    <div style="font-size:12px;color:var(--gold);margin-top:2px;">📚 <?= htmlspecialchars($student['course_name'] ?? 'No course') ?></div>
                    <div style="font-size:12px;color:var(--text-muted);margin-top:2px;"><?= htmlspecialchars($student['email']) ?></div>
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div class="form-group"><label>First Name</label><input type="text" name="first_name" value="<?= htmlspecialchars($student['first_name']) ?>" required></div>
                <div class="form-group"><label>Last Name</label><input type="text" name="last_name" value="<?= htmlspecialchars($student['last_name']) ?>" required></div>
            </div>
            <div class="form-group"><label>Email (cannot change)</label><input type="email" value="<?= htmlspecialchars($student['email']) ?>" disabled style="opacity:0.5;background:#f8fafc;cursor:not-allowed;"></div>
            <div class="form-group"><label>Course (cannot change)</label><input type="text" value="<?= htmlspecialchars($student['course_name'] ?? '') ?>" disabled style="opacity:0.5;background:#f8fafc;cursor:not-allowed;"></div>
            <button type="submit" class="btn-gold">Save Changes ✦</button>
        </form>
    </div>

    <div class="card">
        <div class="card-header"><span class="card-title">🔒 Change Password</span></div>
        <form method="POST">
            <div class="form-group"><label>New Password</label><input type="password" name="new_password" placeholder="Min. 8 characters"></div>
            <div class="form-group"><label>Confirm New Password</label><input type="password" name="confirm_password" placeholder="Repeat your new password"></div>
            <button type="submit" class="btn-gold">Update Password ✦</button>
        </form>
        <div style="margin-top:28px;padding-top:24px;border-top:1px solid #f1f5f9;">
            <div style="font-size:11px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:var(--text-muted);margin-bottom:14px;">Account Information</div>
            <div style="font-size:13px;line-height:2.2;">
                <div>📅 Member since: <strong style="color:var(--navy);"><?= date('F j, Y', strtotime($student['created_at'])) ?></strong></div>
                <div>🎂 Date of birth: <strong style="color:var(--navy);"><?= $student['date_of_birth'] ? date('F j, Y', strtotime($student['date_of_birth'])) : '—' ?></strong></div>
                <div>✅ Verification: <strong style="color:#059669;">Email Verified</strong></div>
            </div>
        </div>
    </div>
</div>
<?php include 'footer.php'; ?>
