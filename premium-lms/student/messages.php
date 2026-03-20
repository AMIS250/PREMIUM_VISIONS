<?php
require_once '../includes/config.php';
include 'header.php';
$student_id = $_SESSION['student_id'];
$course_id  = $student['course_id'];

// Mark messages read
$db->query("UPDATE messages SET is_read=1 WHERE receiver_type='student' AND receiver_id=$student_id");

// Send message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_msg'])) {
    $body    = sanitize($_POST['body'] ?? '');
    $recv_id = (int)($_POST['receiver_id'] ?? 0);
    $recv_type = sanitize($_POST['receiver_type'] ?? 'trainer');
    $subject = sanitize($_POST['subject'] ?? 'Message from student');
    if ($body && $recv_id) {
        $stmt = $db->prepare("INSERT INTO messages (sender_type,sender_id,receiver_type,receiver_id,subject,body) VALUES ('student',?,?,?,?,?)");
        $stmt->bind_param('isiss', $student_id, $recv_type, $recv_id, $subject, $body);
        $stmt->execute();
    }
}

// Get trainer for this course
$trainer = $db->query("SELECT id, first_name, last_name FROM trainers WHERE course_id=$course_id AND is_verified=1 LIMIT 1")->fetch_assoc();
$selected_trainer = $trainer ? $trainer['id'] : 0;

$messages = $db->query("SELECT m.*, 
    CASE m.sender_type WHEN 'student' THEN (SELECT CONCAT(first_name,' ',last_name) FROM students WHERE id=m.sender_id)
    WHEN 'trainer' THEN (SELECT CONCAT(first_name,' ',last_name) FROM trainers WHERE id=m.sender_id)
    WHEN 'admin' THEN 'Admin' END as sender_name
    FROM messages m 
    WHERE (m.sender_type='student' AND m.sender_id=$student_id) 
       OR (m.receiver_type='student' AND m.receiver_id=$student_id)
    ORDER BY m.sent_at ASC")->fetch_all(MYSQLI_ASSOC);
?>

<div class="section-title">Messages</div>
<div class="section-sub">Communicate with your trainer and receive important updates</div>

<div style="display:grid;grid-template-columns:280px 1fr;gap:24px;height:600px;">
    <!-- Contacts -->
    <div class="card" style="padding:0;overflow:hidden;">
        <div style="padding:20px;border-bottom:1px solid #f1f5f9;font-size:11px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:var(--text-muted);">Conversations</div>
        <?php if ($trainer): ?>
        <div style="padding:16px 20px;background:rgba(201,169,110,0.05);border-left:3px solid var(--gold);cursor:pointer;">
            <div style="display:flex;align-items:center;gap:12px;">
                <div style="width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,var(--gold),var(--gold-light));display:flex;align-items:center;justify-content:center;font-weight:700;color:var(--navy);font-size:16px;"><?= strtoupper(substr($trainer['first_name'],0,1)) ?></div>
                <div>
                    <div style="font-size:13px;font-weight:600;color:var(--navy);"><?= htmlspecialchars($trainer['first_name'].' '.$trainer['last_name']) ?></div>
                    <div style="font-size:11px;color:var(--gold);">Your Trainer</div>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div style="padding:20px;font-size:13px;color:var(--text-muted);">No trainer assigned yet.</div>
        <?php endif; ?>
    </div>

    <!-- Chat Area -->
    <div class="card" style="padding:0;display:flex;flex-direction:column;overflow:hidden;">
        <?php if ($trainer): ?>
        <div style="padding:16px 24px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:12px;">
            <div style="width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,var(--gold),var(--gold-light));display:flex;align-items:center;justify-content:center;font-weight:700;color:var(--navy);"><?= strtoupper(substr($trainer['first_name'],0,1)) ?></div>
            <div>
                <div style="font-weight:600;color:var(--navy);"><?= htmlspecialchars($trainer['first_name'].' '.$trainer['last_name']) ?></div>
                <div style="font-size:11px;color:var(--text-muted);">Trainer — <?= htmlspecialchars($student['course_name']) ?></div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Messages -->
        <div style="flex:1;overflow-y:auto;padding:20px;display:flex;flex-direction:column;gap:12px;" id="msg-container">
            <?php foreach ($messages as $msg): ?>
            <?php $is_me = ($msg['sender_type'] === 'student' && $msg['sender_id'] == $student_id); ?>
            <div style="display:flex;justify-content:<?= $is_me ? 'flex-end' : 'flex-start' ?>;">
                <div style="max-width:70%;background:<?= $is_me ? 'linear-gradient(135deg,var(--navy),#1a3a5c)' : '#f1f5f9' ?>;color:<?= $is_me ? '#fff' : 'var(--text)' ?>;padding:12px 16px;border-radius:<?= $is_me ? '16px 4px 16px 16px' : '4px 16px 16px 16px' ?>;font-size:13px;line-height:1.5;">
                    <?= nl2br(htmlspecialchars($msg['body'])) ?>
                    <div style="font-size:10px;opacity:0.6;margin-top:6px;text-align:right;"><?= date('M j, g:i A', strtotime($msg['sent_at'])) ?></div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($messages)): ?>
            <div style="text-align:center;color:var(--text-muted);font-size:13px;padding:40px;">Send a message to start the conversation</div>
            <?php endif; ?>
        </div>

        <!-- Input -->
        <?php if ($trainer): ?>
        <div style="padding:16px 20px;border-top:1px solid #f1f5f9;">
            <form method="POST" style="display:flex;gap:12px;" id="msg-form">
                <input type="hidden" name="receiver_id" value="<?= $trainer['id'] ?>">
                <input type="hidden" name="receiver_type" value="trainer">
                <input type="hidden" name="send_msg" value="1">
                <input type="hidden" name="subject" value="Message from <?= htmlspecialchars($student['first_name']) ?>">
                <input type="text" name="body" id="msg-input" placeholder="Type a message..." style="flex:1;padding:12px 18px;border:1px solid #e2e8f0;border-radius:50px;font-size:13px;outline:none;font-family:'Montserrat',sans-serif;" required>
                <button type="submit" style="width:44px;height:44px;border-radius:50%;background:linear-gradient(135deg,var(--gold),var(--gold-light));border:none;cursor:pointer;font-size:18px;display:flex;align-items:center;justify-content:center;">➤</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Scroll to bottom
const mc = document.getElementById('msg-container');
if (mc) mc.scrollTop = mc.scrollHeight;

// Auto-poll for new messages every 5s
setInterval(() => {
    fetch('api/poll_messages.php?role=student&id=<?= $student_id ?>')
        .then(r => r.json())
        .then(data => { if (data.new) window.location.reload(); })
        .catch(() => {});
}, 5000);
</script>

@media(max-width:700px){
    [style*="grid-template-columns:280px 1fr"]{grid-template-columns:1fr !important;}
    [style*="height:600px"]{height:auto !important;}
    [style*="grid-template-columns:280px 1fr"]:first-child{display:none !important;}
}
<?php include 'footer.php'; ?>
