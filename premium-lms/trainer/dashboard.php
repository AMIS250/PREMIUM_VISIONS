<?php
require_once '../includes/config.php';
include 'header.php';
$trainer_id = $_SESSION['trainer_id'];
$course_id  = $trainer['course_id'];

$total_students = $db->query("SELECT COUNT(*) as c FROM students WHERE course_id=$course_id AND is_verified=1")->fetch_assoc()['c'];
$total_chapters = $db->query("SELECT COUNT(*) as c FROM chapters WHERE course_id=$course_id")->fetch_assoc()['c'];
$total_assignments = $db->query("SELECT COUNT(*) as c FROM assignments WHERE course_id=$course_id")->fetch_assoc()['c'];
$pending_grade = $db->query("SELECT COUNT(*) as c FROM assignment_submissions s JOIN assignments a ON s.assignment_id=a.id WHERE a.course_id=$course_id AND s.is_graded=0")->fetch_assoc()['c'];
$recent_submissions = $db->query("SELECT s.*, a.title as assign_title, st.first_name, st.last_name FROM assignment_submissions s JOIN assignments a ON s.assignment_id=a.id JOIN students st ON s.student_id=st.id WHERE a.course_id=$course_id ORDER BY s.submitted_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
$recent_attempts = $db->query("SELECT ea.*, e.title as exam_title, st.first_name, st.last_name FROM exam_attempts ea JOIN exams e ON ea.exam_id=e.id JOIN students st ON ea.student_id=st.id WHERE e.course_id=$course_id ORDER BY ea.submitted_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
?>

<div style="background:linear-gradient(135deg,#1a0a28 0%,#2d0f40 100%);border-radius:20px;padding:36px 40px;margin-bottom:28px;position:relative;overflow:hidden;">
    <div style="position:absolute;right:-20px;top:-20px;width:200px;height:200px;background:radial-gradient(circle,rgba(201,169,110,0.2),transparent 70%);border-radius:50%;"></div>
    <div style="position:relative;z-index:1;">
        <p style="color:var(--gold);font-size:12px;letter-spacing:3px;text-transform:uppercase;margin-bottom:8px;">Trainer Dashboard</p>
        <h2 style="font-family:'Cormorant Garamond',serif;font-size:36px;color:#fff;margin-bottom:8px;">Welcome, <?= htmlspecialchars($trainer['first_name']) ?> ✦</h2>
        <p style="color:rgba(255,255,255,0.6);font-size:14px;">Teaching: <strong style="color:var(--gold)"><?= htmlspecialchars($trainer['course_name']) ?></strong></p>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card"><div class="stat-icon">👥</div><div class="stat-value"><?= $total_students ?></div><div class="stat-label">Enrolled Students</div></div>
    <div class="stat-card"><div class="stat-icon">📖</div><div class="stat-value"><?= $total_chapters ?></div><div class="stat-label">Chapters Created</div></div>
    <div class="stat-card"><div class="stat-icon">📝</div><div class="stat-value"><?= $total_assignments ?></div><div class="stat-label">Assignments Posted</div></div>
    <div class="stat-card" style="<?= $pending_grade>0?'border:1px solid rgba(201,169,110,0.3)':'' ?>">
        <div class="stat-icon">⏳</div>
        <div class="stat-value" style="color:<?= $pending_grade>0?'var(--gold)':'var(--navy)' ?>"><?= $pending_grade ?></div>
        <div class="stat-label">Pending Grades</div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">
    <div class="card">
        <div class="card-header">
            <span class="card-title">📝 Recent Submissions</span>
            <a href="assignments.php" class="btn-gold">View All</a>
        </div>
        <?php if (empty($recent_submissions)): ?>
        <p style="color:var(--text-muted);font-size:13px;">No submissions yet.</p>
        <?php else: foreach ($recent_submissions as $s): ?>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 0;border-bottom:1px solid #f1f5f9;">
            <div>
                <div style="font-size:13px;font-weight:600;color:var(--navy);"><?= htmlspecialchars($s['first_name'].' '.$s['last_name']) ?></div>
                <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($s['assign_title']) ?></div>
            </div>
            <?php if ($s['is_graded']): ?>
            <span class="badge badge-success">Graded</span>
            <?php else: ?>
            <a href="assignments.php?grade=<?= $s['id'] ?>" class="badge badge-gold" style="text-decoration:none;">Grade Now</a>
            <?php endif; ?>
        </div>
        <?php endforeach; endif; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <span class="card-title">🎯 Recent Exam Attempts</span>
            <a href="exams.php" class="btn-gold">View All</a>
        </div>
        <?php if (empty($recent_attempts)): ?>
        <p style="color:var(--text-muted);font-size:13px;">No exam attempts yet.</p>
        <?php else: foreach ($recent_attempts as $a): ?>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 0;border-bottom:1px solid #f1f5f9;">
            <div>
                <div style="font-size:13px;font-weight:600;color:var(--navy);"><?= htmlspecialchars($a['first_name'].' '.$a['last_name']) ?></div>
                <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($a['exam_title']) ?></div>
            </div>
            <span class="badge <?= $a['passed']?'badge-success':'badge-danger' ?>"><?= round($a['percentage']) ?>%</span>
        </div>
        <?php endforeach; endif; ?>
    </div>
</div>

<div style="margin-top:24px;" class="card">
    <div class="card-header">
        <span class="card-title">⚡ Quick Actions</span>
    </div>
    <div style="display:flex;flex-wrap:wrap;gap:12px;">
        <a href="content.php" class="btn-gold">+ Add Chapter</a>
        <a href="assignments.php?new=1" class="btn-gold">+ New Assignment</a>
        <a href="exams.php?new=1" class="btn-gold">+ Create Exam</a>
        <a href="meetings.php?new=1" class="btn-gold">+ Schedule Meeting</a>
        <a href="library.php?new=1" class="btn-gold">+ Upload Book</a>
        <a href="students.php" class="btn-outline">View Student List</a>
    </div>
</div>
<?php include 'footer.php'; ?>
