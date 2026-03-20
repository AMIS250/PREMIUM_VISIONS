<?php
require_once '../includes/config.php';
include 'header.php';
$trainer_id = $_SESSION['trainer_id'];
$course_id  = $trainer['course_id'];
$success = ''; $error = '';

// Create assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_assignment'])) {
    $title    = sanitize($_POST['title'] ?? '');
    $desc     = sanitize($_POST['description'] ?? '');
    $deadline = sanitize($_POST['deadline'] ?? '');
    $max_grade = (int)($_POST['max_grade'] ?? 100);
    $file_path = '';

    if (isset($_FILES['file']) && $_FILES['file']['error'] === 0) {
        $ext   = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
        $fname = 'assign_' . time() . '.' . $ext;
        move_uploaded_file($_FILES['file']['tmp_name'], '../uploads/assignments/' . $fname);
        $file_path = $fname;
    }

    if ($title && $deadline) {
        $stmt = $db->prepare("INSERT INTO assignments (trainer_id, course_id, title, description, file_path, deadline, max_grade) VALUES (?,?,?,?,?,?,?)");
        $stmt->bind_param('iissssi', $trainer_id, $course_id, $title, $desc, $file_path, $deadline, $max_grade);
        $stmt->execute();

        // Notify all students
        $students = $db->query("SELECT id FROM students WHERE course_id=$course_id AND is_verified=1")->fetch_all(MYSQLI_ASSOC);
        foreach ($students as $s) createNotification($db, 'student', $s['id'], "New assignment posted: '$title'", '../student/assignments.php');
        $success = 'Assignment created and students notified!';
    }
}

// Grade submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grade_submission'])) {
    $sub_id   = (int)$_POST['submission_id'];
    $grade    = (int)$_POST['grade'];
    $feedback = sanitize($_POST['feedback'] ?? '');
    $stmt = $db->prepare("UPDATE assignment_submissions SET grade=?, trainer_feedback=?, is_graded=1, graded_at=NOW() WHERE id=?");
    $stmt->bind_param('isi', $grade, $feedback, $sub_id);
    $stmt->execute();

    // Notify student
    $sub = $db->query("SELECT s.student_id, a.title FROM assignment_submissions s JOIN assignments a ON s.assignment_id=a.id WHERE s.id=$sub_id")->fetch_assoc();
    if ($sub) createNotification($db, 'student', $sub['student_id'], "Your assignment '{$sub['title']}' has been graded: $grade points", '../student/assignments.php');
    $success = 'Grade submitted!';
}

$assignments = $db->query("SELECT a.*, COUNT(s.id) as sub_count, SUM(s.is_graded) as graded_count FROM assignments a LEFT JOIN assignment_submissions s ON a.id=s.assignment_id WHERE a.trainer_id=$trainer_id GROUP BY a.id ORDER BY a.created_at DESC")->fetch_all(MYSQLI_ASSOC);

// Grade view
$grade_sub = null;
if (isset($_GET['grade'])) {
    $sub_id = (int)$_GET['grade'];
    $grade_sub = $db->query("SELECT s.*, st.first_name, st.last_name, a.title as assign_title, a.max_grade FROM assignment_submissions s JOIN students st ON s.student_id=st.id JOIN assignments a ON s.assignment_id=a.id WHERE s.id=$sub_id")->fetch_assoc();
}
$show_new = isset($_GET['new']);
?>

<div class="section-title">Assignments</div>
<div class="section-sub">Create assignments, manage submissions, and provide feedback</div>

<?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

<!-- Grade Modal -->
<?php if ($grade_sub): ?>
<div class="modal-overlay show">
<div class="modal">
    <h3>Grade Submission</h3>
    <p style="font-size:14px;color:var(--text-muted);margin-bottom:8px;"><strong><?= htmlspecialchars($grade_sub['first_name'].' '.$grade_sub['last_name']) ?></strong> — <?= htmlspecialchars($grade_sub['assign_title']) ?></p>
    <?php if ($grade_sub['file_path']): ?>
    <p style="margin-bottom:16px;"><a href="../uploads/assignments/<?= htmlspecialchars($grade_sub['file_path']) ?>" download class="btn-outline" style="font-size:11px;padding:6px 14px;">⬇ Download Submission</a></p>
    <?php endif; ?>
    <?php if ($grade_sub['comment']): ?>
    <div style="background:#f8fafc;border-radius:8px;padding:14px;margin-bottom:16px;font-size:13px;color:var(--text-muted);">Student note: <?= htmlspecialchars($grade_sub['comment']) ?></div>
    <?php endif; ?>
    <form method="POST">
        <input type="hidden" name="submission_id" value="<?= $grade_sub['id'] ?>">
        <input type="hidden" name="grade_submission" value="1">
        <div class="form-group">
            <label>Grade (out of <?= $grade_sub['max_grade'] ?>)</label>
            <input type="number" name="grade" min="0" max="<?= $grade_sub['max_grade'] ?>" value="<?= $grade_sub['grade'] ?? '' ?>" required>
        </div>
        <div class="form-group">
            <label>Feedback</label>
            <textarea name="feedback" rows="4" placeholder="Write your feedback for the student..."><?= htmlspecialchars($grade_sub['trainer_feedback'] ?? '') ?></textarea>
        </div>
        <div style="display:flex;gap:12px;">
            <button type="submit" class="btn-gold">Submit Grade ✦</button>
            <a href="assignments.php" class="btn-outline">Cancel</a>
        </div>
    </form>
</div>
</div>
<?php endif; ?>

<!-- Create New -->
<?php if ($show_new || !$assignments): ?>
<div class="card" style="margin-bottom:24px;">
    <div class="card-header"><span class="card-title">➕ New Assignment</span></div>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="create_assignment" value="1">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
            <div class="form-group"><label>Title</label><input type="text" name="title" required placeholder="Assignment title..."></div>
            <div class="form-group"><label>Max Grade</label><input type="number" name="max_grade" value="100" min="1"></div>
        </div>
        <div class="form-group"><label>Description</label><textarea name="description" rows="4" placeholder="Describe the assignment requirements..."></textarea></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
            <div class="form-group"><label>Deadline</label><input type="datetime-local" name="deadline" required></div>
            <div class="form-group"><label>Attachment (optional)</label><input type="file" name="file"></div>
        </div>
        <button type="submit" class="btn-gold">Create &amp; Publish Assignment ✦</button>
    </form>
</div>
<?php else: ?>
<div style="margin-bottom:20px;"><a href="?new=1" class="btn-gold">+ New Assignment</a></div>
<?php endif; ?>

<!-- Assignments List -->
<?php foreach ($assignments as $a): ?>
<div class="card" style="margin-bottom:20px;">
    <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:16px;">
        <div>
            <h3 style="font-family:'Cormorant Garamond',serif;font-size:22px;color:var(--navy);margin-bottom:4px;"><?= htmlspecialchars($a['title']) ?></h3>
            <p style="font-size:13px;color:var(--text-muted);">Due: <?= date('M j, Y g:i A', strtotime($a['deadline'])) ?> · Max: <?= $a['max_grade'] ?> pts</p>
        </div>
        <div style="text-align:right;">
            <div style="font-size:28px;font-weight:700;color:var(--navy);font-family:'Cormorant Garamond',serif;"><?= $a['sub_count'] ?></div>
            <div style="font-size:11px;color:var(--text-muted);">submissions (<?= $a['graded_count'] ?> graded)</div>
        </div>
    </div>
    <?php if ($a['sub_count'] > 0): ?>
    <?php
    $subs = $db->query("SELECT s.*, st.first_name, st.last_name FROM assignment_submissions s JOIN students st ON s.student_id=st.id WHERE s.assignment_id={$a['id']} ORDER BY s.submitted_at DESC")->fetch_all(MYSQLI_ASSOC);
    ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Student</th><th>Submitted</th><th>File</th><th>Grade</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($subs as $s): ?>
        <tr>
            <td style="font-weight:600;"><?= htmlspecialchars($s['first_name'].' '.$s['last_name']) ?></td>
            <td style="font-size:12px;color:var(--text-muted);"><?= date('M j, Y', strtotime($s['submitted_at'])) ?></td>
            <td><?php if ($s['file_path']): ?><a href="../uploads/assignments/<?= htmlspecialchars($s['file_path']) ?>" download style="color:var(--gold);font-size:12px;">⬇ Download</a><?php else: ?>—<?php endif; ?></td>
            <td><?= $s['is_graded'] ? '<span class="badge badge-success">'.$s['grade'].'/'.$a['max_grade'].'</span>' : '<span class="badge badge-gold">Pending</span>' ?></td>
            <td><a href="?grade=<?= $s['id'] ?>" class="btn-gold" style="font-size:10px;padding:5px 12px;">Grade</a></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>
<?php endforeach; ?>
<?php include 'footer.php'; ?>
