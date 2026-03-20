<?php
require_once '../includes/config.php';
include 'header.php';

$student_id = $_SESSION['student_id'];
$course_id  = $student['course_id'];

$error = ''; $success = '';

// Handle assignment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_assignment'])) {
    $assign_id = (int)$_POST['assignment_id'];
    $comment   = sanitize($_POST['comment'] ?? '');
    $file_path = '';

    if (isset($_FILES['submission']) && $_FILES['submission']['error'] === 0) {
        $ext    = pathinfo($_FILES['submission']['name'], PATHINFO_EXTENSION);
        $fname  = 'submission_' . $student_id . '_' . $assign_id . '_' . time() . '.' . $ext;
        $target = '../uploads/assignments/' . $fname;
        if (move_uploaded_file($_FILES['submission']['tmp_name'], $target)) {
            $file_path = $fname;
        }
    }

    // Check existing
    $existing = $db->query("SELECT id FROM assignment_submissions WHERE assignment_id=$assign_id AND student_id=$student_id")->fetch_assoc();
    if ($existing) {
        $stmt = $db->prepare("UPDATE assignment_submissions SET file_path=?, comment=?, submitted_at=NOW() WHERE assignment_id=? AND student_id=?");
        $stmt->bind_param('ssii', $file_path, $comment, $assign_id, $student_id);
        $stmt->execute();
        $success = 'Assignment resubmitted successfully!';
    } else {
        $stmt = $db->prepare("INSERT INTO assignment_submissions (assignment_id, student_id, file_path, comment) VALUES (?,?,?,?)");
        $stmt->bind_param('iiss', $assign_id, $student_id, $file_path, $comment);
        $stmt->execute();
        $success = 'Assignment submitted successfully!';
    }

    // Notify trainer
    $assign = $db->query("SELECT title FROM assignments WHERE id=$assign_id")->fetch_assoc();
    $trainer = $db->query("SELECT id FROM trainers WHERE course_id=$course_id")->fetch_assoc();
    if ($trainer && $assign) {
        $sname = $student['first_name'].' '.$student['last_name'];
        createNotification($db, 'trainer', $trainer['id'], "Student '$sname' submitted assignment: '{$assign['title']}'", '../trainer/assignments.php');
    }
}

$assignments = $db->query("SELECT a.*, sub.id as sub_id, sub.submitted_at, sub.grade, sub.is_graded, sub.trainer_feedback, sub.comment as my_comment, sub.file_path as my_file FROM assignments a LEFT JOIN assignment_submissions sub ON a.id=sub.assignment_id AND sub.student_id=$student_id WHERE a.course_id=$course_id ORDER BY a.deadline ASC")->fetch_all(MYSQLI_ASSOC);
?>

<div class="section-title">Assignments</div>
<div class="section-sub">Download, complete, and submit your assignments. Track feedback from your trainer.</div>

<?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>

<?php if (empty($assignments)): ?>
<div class="card" style="text-align:center;padding:60px;">
    <div style="font-size:60px;margin-bottom:16px;">📝</div>
    <h3 style="font-family:'Cormorant Garamond',serif;font-size:24px;color:var(--navy);margin-bottom:8px;">No Assignments Yet</h3>
    <p style="color:var(--text-muted);">Your trainer hasn't posted any assignments yet.</p>
</div>
<?php else: ?>
<div style="display:flex;flex-direction:column;gap:20px;">
    <?php foreach ($assignments as $a): ?>
    <?php
    $is_overdue = strtotime($a['deadline']) < time() && !$a['sub_id'];
    $deadline_str = date('M j, Y g:i A', strtotime($a['deadline']));
    ?>
    <div class="card">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:20px;">
            <div style="flex:1;">
                <div style="display:flex;align-items:center;gap:12px;margin-bottom:8px;">
                    <h3 style="font-family:'Cormorant Garamond',serif;font-size:22px;color:var(--navy);"><?= htmlspecialchars($a['title']) ?></h3>
                    <?php if ($a['is_graded']): ?>
                        <span class="badge badge-success">Graded: <?= $a['grade'] ?>/<?= $a['max_grade'] ?></span>
                    <?php elseif ($a['sub_id']): ?>
                        <span class="badge badge-info">Submitted</span>
                    <?php elseif ($is_overdue): ?>
                        <span class="badge badge-danger">Overdue</span>
                    <?php else: ?>
                        <span class="badge badge-gold">Pending</span>
                    <?php endif; ?>
                </div>
                <p style="font-size:13px;color:var(--text-muted);margin-bottom:12px;line-height:1.6;"><?= htmlspecialchars($a['description']) ?></p>
                <div style="display:flex;gap:20px;font-size:12px;color:var(--text-muted);">
                    <span>📅 Due: <strong style="color:<?= $is_overdue ? '#ef4444' : 'var(--navy)' ?>"><?= $deadline_str ?></strong></span>
                    <span>⭐ Max: <strong style="color:var(--navy)"><?= $a['max_grade'] ?> points</strong></span>
                </div>

                <?php if ($a['file_path']): ?>
                <div style="margin-top:12px;">
                    <a href="../uploads/assignments/<?= htmlspecialchars($a['file_path']) ?>" download class="btn-outline" style="font-size:11px;padding:8px 16px;">⬇ Download Assignment File</a>
                </div>
                <?php endif; ?>

                <!-- Trainer Feedback -->
                <?php if ($a['trainer_feedback']): ?>
                <div style="margin-top:16px;background:rgba(16,185,129,0.05);border:1px solid rgba(16,185,129,0.2);border-radius:10px;padding:16px;">
                    <div style="font-size:11px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:#059669;margin-bottom:6px;">Trainer Feedback</div>
                    <p style="font-size:13px;color:var(--text);"><?= nl2br(htmlspecialchars($a['trainer_feedback'])) ?></p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Submission Panel -->
            <div style="width:300px;flex-shrink:0;">
                <?php if ($a['sub_id']): ?>
                <div style="background:#f8fafc;border-radius:12px;padding:20px;border:1px solid #e2e8f0;">
                    <div style="font-size:12px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:var(--text-muted);margin-bottom:12px;">Your Submission</div>
                    <?php if ($a['my_file']): ?>
                    <a href="../uploads/assignments/<?= htmlspecialchars($a['my_file']) ?>" download style="font-size:13px;color:var(--gold);display:block;margin-bottom:8px;">📎 <?= htmlspecialchars($a['my_file']) ?></a>
                    <?php endif; ?>
                    <?php if ($a['my_comment']): ?>
                    <p style="font-size:12px;color:var(--text-muted);"><?= htmlspecialchars($a['my_comment']) ?></p>
                    <?php endif; ?>
                    <div style="font-size:11px;color:var(--text-muted);margin-top:8px;">Submitted: <?= date('M j, Y', strtotime($a['submitted_at'])) ?></div>
                </div>
                <?php endif; ?>

                <?php if (!$a['is_graded']): ?>
                <div style="margin-top:<?= $a['sub_id'] ? '12px' : '0' ?>;">
                    <button onclick="document.getElementById('submit-form-<?= $a['id'] ?>').style.display='block';this.style.display='none'" class="btn-gold" style="width:100%">
                        <?= $a['sub_id'] ? '🔄 Resubmit' : '📤 Submit Assignment' ?>
                    </button>
                    <div id="submit-form-<?= $a['id'] ?>" style="display:none;margin-top:12px;">
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="assignment_id" value="<?= $a['id'] ?>">
                            <input type="hidden" name="submit_assignment" value="1">
                            <div style="margin-bottom:10px;">
                                <label style="font-size:11px;font-weight:600;color:var(--text-muted);display:block;margin-bottom:4px;">Attach File</label>
                                <input type="file" name="submission" style="font-size:12px;width:100%;">
                            </div>
                            <div style="margin-bottom:10px;">
                                <label style="font-size:11px;font-weight:600;color:var(--text-muted);display:block;margin-bottom:4px;">Comment</label>
                                <textarea name="comment" style="width:100%;padding:10px;border:1px solid #e2e8f0;border-radius:8px;font-size:13px;font-family:'Montserrat',sans-serif;resize:vertical;" rows="3" placeholder="Optional note to your trainer..."></textarea>
                            </div>
                            <button type="submit" class="btn-gold" style="width:100%;font-size:11px;">Submit ✦</button>
                        </form>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>


@media(max-width:700px){
    [style*="width:300px"]{width:100% !important;}
    [style*="display:flex;align-items:flex-start;justify-content:space-between;gap:20px"]{flex-direction:column !important;}
}
<?php include 'footer.php'; ?>
