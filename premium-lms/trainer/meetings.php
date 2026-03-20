<?php
require_once '../includes/config.php';
include 'header.php';
$trainer_id = $_SESSION['trainer_id'];
$course_id  = $trainer['course_id'];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_meeting'])) {
        $title   = sanitize($_POST['title'] ?? '');
        $desc    = sanitize($_POST['description'] ?? '');
        $link    = sanitize($_POST['meeting_link'] ?? '');
        $date    = sanitize($_POST['meeting_date'] ?? '');
        if ($title && $date) {
            $stmt = $db->prepare("INSERT INTO meetings (trainer_id, course_id, title, description, meeting_link, meeting_date) VALUES (?,?,?,?,?,?)");
            $stmt->bind_param('iissss', $trainer_id, $course_id, $title, $desc, $link, $date);
            $stmt->execute();
            $students = $db->query("SELECT id FROM students WHERE course_id=$course_id AND is_verified=1")->fetch_all(MYSQLI_ASSOC);
            foreach ($students as $s) createNotification($db, 'student', $s['id'], "New meeting scheduled: '$title' on ".date('M j, Y', strtotime($date)), '../student/meetings.php');
            $success = 'Meeting scheduled and students notified!';
        }
    } elseif (isset($_POST['mark_past'])) {
        $mid = (int)$_POST['meeting_id'];
        $rec = sanitize($_POST['recording_link'] ?? '');
        $stmt = $db->prepare("UPDATE meetings SET is_past=1, recording_link=? WHERE id=? AND trainer_id=?");
        $stmt = $db->prepare("UPDATE meetings SET is_past=1, recording_link=? WHERE id=? AND trainer_id=?");
        $stmt->bind_param('sii', $rec, $mid, $trainer_id);
        $stmt->execute();
        $success = 'Meeting marked as past.';
    } elseif (isset($_POST['delete_meeting'])) {
        $mid = (int)$_POST['meeting_id'];
        $db->query("DELETE FROM meetings WHERE id=$mid AND trainer_id=$trainer_id");
        $success = 'Meeting deleted.';
    }
}

$upcoming = $db->query("SELECT * FROM meetings WHERE trainer_id=$trainer_id AND is_past=0 ORDER BY meeting_date ASC")->fetch_all(MYSQLI_ASSOC);
$past     = $db->query("SELECT * FROM meetings WHERE trainer_id=$trainer_id AND is_past=1 ORDER BY meeting_date DESC LIMIT 20")->fetch_all(MYSQLI_ASSOC);
$show_new = isset($_GET['new']);
?>
<div class="section-title">Meetings & Sessions</div>
<div class="section-sub">Schedule live sessions and manage recordings</div>
<?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

<?php if ($show_new): ?>
<div class="card" style="margin-bottom:24px;">
    <div class="card-header"><span class="card-title">➕ Schedule New Meeting</span></div>
    <form method="POST">
        <input type="hidden" name="create_meeting" value="1">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
            <div class="form-group"><label>Meeting Title</label><input type="text" name="title" required></div>
            <div class="form-group"><label>Date & Time</label><input type="datetime-local" name="meeting_date" required></div>
        </div>
        <div class="form-group"><label>Meeting Link (Zoom / Google Meet)</label><input type="url" name="meeting_link" placeholder="https://zoom.us/j/..."></div>
        <div class="form-group"><label>Description</label><textarea name="description" rows="3"></textarea></div>
        <button type="submit" class="btn-gold">Schedule Meeting ✦</button>
    </form>
</div>
<?php else: ?>
<div style="margin-bottom:20px;"><a href="?new=1" class="btn-gold">+ Schedule Meeting</a></div>
<?php endif; ?>

<h3 style="font-family:'Cormorant Garamond',serif;font-size:20px;color:var(--navy);margin-bottom:16px;">🔴 Upcoming</h3>
<?php if (empty($upcoming)): ?>
<div class="card" style="margin-bottom:24px;"><p style="color:var(--text-muted);">No upcoming meetings.</p></div>
<?php else: ?>
<div style="display:flex;flex-direction:column;gap:12px;margin-bottom:24px;">
<?php foreach ($upcoming as $m): ?>
<div class="card" style="padding:20px;">
    <div style="display:flex;align-items:center;justify-content:space-between;">
        <div>
            <h4 style="font-family:'Cormorant Garamond',serif;font-size:18px;color:var(--navy);margin-bottom:4px;"><?= htmlspecialchars($m['title']) ?></h4>
            <div style="font-size:12px;color:var(--text-muted);">📅 <?= date('l, M j, Y — g:i A', strtotime($m['meeting_date'])) ?></div>
            <?php if ($m['meeting_link']): ?><div style="font-size:12px;margin-top:4px;"><a href="<?= htmlspecialchars($m['meeting_link']) ?>" target="_blank" style="color:var(--gold);">🔗 <?= htmlspecialchars($m['meeting_link']) ?></a></div><?php endif; ?>
        </div>
        <div style="display:flex;gap:8px;">
            <form method="POST" style="display:flex;gap:8px;align-items:center;">
                <input type="hidden" name="meeting_id" value="<?= $m['id'] ?>">
                <input type="text" name="recording_link" placeholder="Recording URL..." style="padding:8px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:12px;width:200px;">
                <button type="submit" name="mark_past" value="1" class="btn-outline" style="font-size:11px;padding:8px 14px;">✓ Mark Past</button>
            </form>
            <form method="POST" onsubmit="return confirm('Delete?')">
                <input type="hidden" name="meeting_id" value="<?= $m['id'] ?>">
                <button type="submit" name="delete_meeting" value="1" class="btn-danger">🗑</button>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<h3 style="font-family:'Cormorant Garamond',serif;font-size:20px;color:var(--navy);margin-bottom:16px;">📹 Past Sessions</h3>
<div style="display:flex;flex-direction:column;gap:10px;">
<?php foreach ($past as $m): ?>
<div class="card" style="padding:16px;">
    <div style="display:flex;align-items:center;justify-content:space-between;">
        <div>
            <h4 style="font-size:14px;font-weight:600;color:var(--navy);margin-bottom:3px;"><?= htmlspecialchars($m['title']) ?></h4>
            <div style="font-size:11px;color:var(--text-muted);"><?= date('M j, Y', strtotime($m['meeting_date'])) ?></div>
        </div>
        <div style="display:flex;gap:8px;align-items:center;">
            <?php if ($m['recording_link']): ?><a href="<?= htmlspecialchars($m['recording_link']) ?>" target="_blank" class="badge badge-info">Recording ▶</a><?php else: ?><span style="font-size:12px;color:var(--text-muted);">No recording</span><?php endif; ?>
            <form method="POST" onsubmit="return confirm('Delete?')"><input type="hidden" name="meeting_id" value="<?= $m['id'] ?>"><button type="submit" name="delete_meeting" value="1" class="btn-danger" style="padding:4px 8px;font-size:10px;">🗑</button></form>
        </div>
    </div>
</div>
<?php endforeach; ?>
<?php if (empty($past)): ?><p style="color:var(--text-muted);font-size:13px;">No past sessions yet.</p><?php endif; ?>
</div>
<?php include 'footer.php'; ?>
