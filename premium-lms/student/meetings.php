<?php
require_once '../includes/config.php';
include 'header.php';
$course_id = $student['course_id'];
$upcoming = $db->query("SELECT m.*, t.first_name, t.last_name FROM meetings m JOIN trainers t ON m.trainer_id=t.id WHERE m.course_id=$course_id AND m.is_past=0 ORDER BY m.meeting_date ASC")->fetch_all(MYSQLI_ASSOC);
$past = $db->query("SELECT m.*, t.first_name, t.last_name FROM meetings m JOIN trainers t ON m.trainer_id=t.id WHERE m.course_id=$course_id AND m.is_past=1 ORDER BY m.meeting_date DESC LIMIT 20")->fetch_all(MYSQLI_ASSOC);
?>
<div class="section-title">Meetings & Sessions</div>
<div class="section-sub">Join live sessions or watch past recordings</div>

<h3 style="font-family:'Cormorant Garamond',serif;font-size:20px;color:var(--navy);margin-bottom:16px;">🔴 Upcoming Sessions</h3>
<?php if (empty($upcoming)): ?>
<div class="card" style="margin-bottom:28px;"><p style="color:var(--text-muted);">No upcoming sessions scheduled.</p></div>
<?php else: ?>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px;margin-bottom:28px;">
<?php foreach ($upcoming as $m): ?>
<div class="card" style="border-top:3px solid var(--gold);">
    <div style="font-size:11px;color:var(--gold);font-weight:700;letter-spacing:2px;text-transform:uppercase;margin-bottom:8px;">UPCOMING</div>
    <h4 style="font-family:'Cormorant Garamond',serif;font-size:20px;color:var(--navy);margin-bottom:6px;"><?= htmlspecialchars($m['title']) ?></h4>
    <p style="font-size:13px;color:var(--text-muted);margin-bottom:10px;"><?= htmlspecialchars($m['description']) ?></p>
    <div style="font-size:12px;color:var(--text-muted);margin-bottom:4px;">📅 <?= date('l, M j, Y — g:i A', strtotime($m['meeting_date'])) ?></div>
    <div style="font-size:12px;color:var(--text-muted);margin-bottom:16px;">👨‍🏫 <?= htmlspecialchars($m['first_name'].' '.$m['last_name']) ?></div>
    <?php if ($m['meeting_link']): ?>
    <a href="<?= htmlspecialchars($m['meeting_link']) ?>" target="_blank" class="btn-gold" style="display:block;text-align:center;">🔗 Join Live Session</a>
    <?php endif; ?>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<h3 style="font-family:'Cormorant Garamond',serif;font-size:20px;color:var(--navy);margin-bottom:16px;">📹 Past Recordings</h3>
<?php if (empty($past)): ?>
<div class="card"><p style="color:var(--text-muted);">No past session recordings available yet.</p></div>
<?php else: ?>
<div style="display:flex;flex-direction:column;gap:12px;">
<?php foreach ($past as $m): ?>
<div class="card" style="padding:20px;">
    <div style="display:flex;align-items:center;justify-content:space-between;">
        <div style="flex:1;">
            <h4 style="font-family:'Cormorant Garamond',serif;font-size:18px;color:var(--navy);margin-bottom:4px;"><?= htmlspecialchars($m['title']) ?></h4>
            <div style="font-size:12px;color:var(--text-muted);">📅 <?= date('M j, Y', strtotime($m['meeting_date'])) ?> — <?= htmlspecialchars($m['first_name'].' '.$m['last_name']) ?></div>
        </div>
        <?php if ($m['recording_link']): ?>
        <a href="<?= htmlspecialchars($m['recording_link']) ?>" target="_blank" class="btn-outline" style="font-size:11px;padding:8px 16px;">▶ Watch Recording</a>
        <?php else: ?>
        <span style="font-size:12px;color:var(--text-muted);">No recording</span>
        <?php endif; ?>
    </div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php include 'footer.php'; ?>
