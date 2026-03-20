<?php
require_once '../includes/config.php';
include 'header.php';
$trainer_id = $_SESSION['trainer_id'];
$course_id  = $trainer['course_id'];

$db->query("UPDATE messages SET is_read=1 WHERE receiver_type='trainer' AND receiver_id=$trainer_id");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_msg'])) {
    $body     = sanitize($_POST['body'] ?? '');
    $recv_id  = (int)($_POST['receiver_id'] ?? 0);
    $recv_type = sanitize($_POST['receiver_type'] ?? 'student');
    $subject  = 'Message from Trainer';
    if ($body && $recv_id) {
        $stmt = $db->prepare("INSERT INTO messages (sender_type,sender_id,receiver_type,receiver_id,subject,body) VALUES ('trainer',?,?,?,?,?)");
        $stmt->bind_param('isiss', $trainer_id, $recv_type, $recv_id, $subject, $body);
        $stmt->execute();
    }
}

$active_student = isset($_GET['student']) ? (int)$_GET['student'] : 0;
$students = $db->query("SELECT id,first_name,last_name FROM students WHERE course_id=$course_id AND is_verified=1 ORDER BY first_name")->fetch_all(MYSQLI_ASSOC);
if (!$active_student && !empty($students)) $active_student = $students[0]['id'];

$messages = [];
if ($active_student) {
    $messages = $db->query("SELECT m.* FROM messages m WHERE 
        (m.sender_type='trainer' AND m.sender_id=$trainer_id AND m.receiver_type='student' AND m.receiver_id=$active_student) OR
        (m.sender_type='student' AND m.sender_id=$active_student AND m.receiver_type='trainer' AND m.receiver_id=$trainer_id)
        ORDER BY m.sent_at ASC")->fetch_all(MYSQLI_ASSOC);
}
$active = $active_student ? $db->query("SELECT * FROM students WHERE id=$active_student")->fetch_assoc() : null;
?>
<div class="section-title">Messages</div>
<div class="section-sub">Communicate with your students</div>
<div style="display:grid;grid-template-columns:280px 1fr;gap:24px;height:600px;">
    <div class="card" style="padding:0;overflow-y:auto;">
        <div style="padding:16px 20px;border-bottom:1px solid #f1f5f9;font-size:11px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:var(--text-muted);">Students</div>
        <?php foreach ($students as $s): ?>
        <?php $unread_count = $db->query("SELECT COUNT(*) as c FROM messages WHERE sender_type='student' AND sender_id={$s['id']} AND receiver_type='trainer' AND receiver_id=$trainer_id AND is_read=0")->fetch_assoc()['c']; ?>
        <a href="?student=<?= $s['id'] ?>" style="display:flex;align-items:center;gap:12px;padding:14px 20px;text-decoration:none;background:<?= $s['id']==$active_student?'rgba(201,169,110,0.08)':'transparent' ?>;border-left:3px solid <?= $s['id']==$active_student?'var(--gold)':'transparent' ?>;">
            <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--gold),var(--gold-light));display:flex;align-items:center;justify-content:center;font-weight:700;color:var(--navy);font-size:14px;"><?= strtoupper(substr($s['first_name'],0,1)) ?></div>
            <div style="flex:1;"><div style="font-size:13px;font-weight:600;color:var(--navy);"><?= htmlspecialchars($s['first_name'].' '.$s['last_name']) ?></div></div>
            <?php if ($unread_count > 0): ?><span style="background:var(--gold);color:var(--navy);border-radius:50%;width:18px;height:18px;font-size:10px;font-weight:700;display:flex;align-items:center;justify-content:center;"><?= $unread_count ?></span><?php endif; ?>
        </a>
        <?php endforeach; ?>
        <?php if (empty($students)): ?><div style="padding:20px;font-size:13px;color:var(--text-muted);">No students enrolled yet.</div><?php endif; ?>
    </div>

    <div class="card" style="padding:0;display:flex;flex-direction:column;">
        <?php if ($active): ?>
        <div style="padding:16px 24px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:12px;">
            <div style="width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,var(--gold),var(--gold-light));display:flex;align-items:center;justify-content:center;font-weight:700;color:var(--navy);"><?= strtoupper(substr($active['first_name'],0,1)) ?></div>
            <div>
                <div style="font-weight:600;color:var(--navy);"><?= htmlspecialchars($active['first_name'].' '.$active['last_name']) ?></div>
                <div style="font-size:11px;color:var(--text-muted);">Student</div>
            </div>
        </div>
        <div style="flex:1;overflow-y:auto;padding:20px;display:flex;flex-direction:column;gap:12px;" id="msg-container">
            <?php foreach ($messages as $msg): ?>
            <?php $is_me = ($msg['sender_type']==='trainer'); ?>
            <div style="display:flex;justify-content:<?= $is_me?'flex-end':'flex-start' ?>;">
                <div style="max-width:70%;background:<?= $is_me?'linear-gradient(135deg,#1a0a28,#2d0f40)':'#f1f5f9' ?>;color:<?= $is_me?'#fff':'var(--text)' ?>;padding:12px 16px;border-radius:<?= $is_me?'16px 4px 16px 16px':'4px 16px 16px 16px' ?>;font-size:13px;">
                    <?= nl2br(htmlspecialchars($msg['body'])) ?>
                    <div style="font-size:10px;opacity:0.5;margin-top:4px;"><?= date('M j, g:i A',strtotime($msg['sent_at'])) ?></div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($messages)): ?><div style="text-align:center;color:var(--text-muted);font-size:13px;padding:40px;">Start the conversation</div><?php endif; ?>
        </div>
        <div style="padding:16px 20px;border-top:1px solid #f1f5f9;">
            <form method="POST" style="display:flex;gap:12px;">
                <input type="hidden" name="receiver_id" value="<?= $active_student ?>">
                <input type="hidden" name="receiver_type" value="student">
                <input type="hidden" name="send_msg" value="1">
                <input type="text" name="body" placeholder="Type a message..." style="flex:1;padding:12px 18px;border:1px solid #e2e8f0;border-radius:50px;font-size:13px;outline:none;" required>
                <button type="submit" style="width:44px;height:44px;border-radius:50%;background:linear-gradient(135deg,var(--gold),var(--gold-light));border:none;cursor:pointer;font-size:18px;">➤</button>
            </form>
        </div>
        <?php else: ?><div style="flex:1;display:flex;align-items:center;justify-content:center;color:var(--text-muted);font-size:13px;">Select a student to message</div><?php endif; ?>
    </div>
</div>
<script>const mc=document.getElementById('msg-container');if(mc)mc.scrollTop=mc.scrollHeight;setInterval(()=>{fetch('../api/poll_messages.php?role=trainer&id=<?= $trainer_id ?>').then(r=>r.json()).then(d=>{if(d.new)window.location.reload()}).catch(()=>{})},5000);</script>

@media(max-width:700px){
    [style*="grid-template-columns:280px 1fr"]{grid-template-columns:1fr !important;}
    [style*="height:600px"]{height:auto !important;}
}
<?php include 'footer.php'; ?>
