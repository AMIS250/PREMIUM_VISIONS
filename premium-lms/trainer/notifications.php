<?php
require_once '../includes/config.php';
include 'header.php';
$trainer_id = $_SESSION['trainer_id'];
$db->query("UPDATE notifications SET is_read=1 WHERE user_type='trainer' AND user_id=$trainer_id");
$notifs = $db->query("SELECT * FROM notifications WHERE user_type='trainer' AND user_id=$trainer_id ORDER BY created_at DESC LIMIT 50")->fetch_all(MYSQLI_ASSOC);
?>
<div class="section-title">Notifications</div>
<div class="section-sub">Student activity and platform updates</div>
<?php if (empty($notifs)): ?>
<div class="card" style="text-align:center;padding:60px;"><div style="font-size:60px;margin-bottom:16px;">🔔</div><h3 style="font-family:'Cormorant Garamond',serif;font-size:24px;color:var(--navy);margin-bottom:8px;">No Notifications</h3><p style="color:var(--text-muted);">Student activity will appear here.</p></div>
<?php else: ?>
<div class="card">
<?php foreach ($notifs as $n): ?>
<div style="display:flex;align-items:flex-start;gap:16px;padding:16px 0;border-bottom:1px solid #f8fafc;">
    <div style="width:40px;height:40px;border-radius:50%;background:rgba(201,169,110,0.1);display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;">🔔</div>
    <div style="flex:1;">
        <div style="font-size:13px;color:var(--text);line-height:1.5;margin-bottom:4px;"><?= htmlspecialchars($n['message']) ?></div>
        <div style="font-size:11px;color:var(--text-muted);"><?= date('M j, Y g:i A', strtotime($n['created_at'])) ?></div>
    </div>
    <?php if ($n['link']): ?><a href="<?= htmlspecialchars($n['link']) ?>" class="btn-gold" style="font-size:10px;padding:5px 12px;flex-shrink:0;">View →</a><?php endif; ?>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php include 'footer.php'; ?>
