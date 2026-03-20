<?php
require_once '../includes/config.php';
include 'header.php';

$student_id  = $_SESSION['student_id'];
$course_id   = $student['course_id'];

// Stats
$total_sub   = $db->query("SELECT COUNT(*) as c FROM subchapters sc JOIN chapters ch ON sc.chapter_id=ch.id WHERE ch.course_id=$course_id AND ch.is_published=1 AND sc.is_published=1")->fetch_assoc()['c'];
$completed   = $db->query("SELECT COUNT(*) as c FROM student_progress WHERE student_id=$student_id AND is_completed=1")->fetch_assoc()['c'];
$progress_pct = $total_sub > 0 ? round(($completed/$total_sub)*100) : 0;

$total_assign = $db->query("SELECT COUNT(*) as c FROM assignments WHERE course_id=$course_id")->fetch_assoc()['c'];
$submitted    = $db->query("SELECT COUNT(*) as c FROM assignment_submissions WHERE student_id=$student_id")->fetch_assoc()['c'];
$pending_assign = $total_assign - $submitted;

$upcoming_exams = $db->query("SELECT * FROM exams WHERE course_id=$course_id AND is_published=1 ORDER BY created_at DESC LIMIT 3")->fetch_all(MYSQLI_ASSOC);
$recent_assignments = $db->query("SELECT a.*, s.submitted_at, s.grade, s.is_graded FROM assignments a LEFT JOIN assignment_submissions s ON a.id=s.assignment_id AND s.student_id=$student_id WHERE a.course_id=$course_id ORDER BY a.created_at DESC LIMIT 4")->fetch_all(MYSQLI_ASSOC);

// Recent activity
$recent_progress = $db->query("SELECT sp.*, sc.title as sub_title, ch.title as ch_title FROM student_progress sp JOIN subchapters sc ON sp.subchapter_id=sc.id JOIN chapters ch ON sc.chapter_id=ch.id WHERE sp.student_id=$student_id ORDER BY sp.completed_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

// Upcoming meeting
$next_meeting = $db->query("SELECT * FROM meetings WHERE course_id=$course_id AND is_past=0 AND meeting_date > NOW() ORDER BY meeting_date ASC LIMIT 1")->fetch_assoc();
?>

<!-- Welcome Banner -->
<div style="background:linear-gradient(135deg,var(--navy) 0%,#1a3a5c 100%);border-radius:20px;padding:36px 40px;margin-bottom:28px;position:relative;overflow:hidden;">
    <div style="position:absolute;right:-20px;top:-20px;width:200px;height:200px;background:radial-gradient(circle,rgba(201,169,110,0.2),transparent 70%);border-radius:50%;"></div>
    <div style="position:absolute;bottom:-40px;left:60%;width:150px;height:150px;background:radial-gradient(circle,rgba(201,169,110,0.1),transparent 70%);border-radius:50%;"></div>
    <div style="position:relative;z-index:1;">
        <p style="color:var(--gold);font-size:12px;letter-spacing:3px;text-transform:uppercase;margin-bottom:8px;">Welcome back</p>
        <h2 style="font-family:'Cormorant Garamond',serif;font-size:36px;color:#fff;margin-bottom:8px;">
            <?= htmlspecialchars($student['first_name']) ?> <?= htmlspecialchars($student['last_name']) ?> ✦
        </h2>
        <p style="color:rgba(255,255,255,0.6);font-size:14px;margin-bottom:24px;">
            Enrolled in: <strong style="color:var(--gold)"><?= htmlspecialchars($student['course_name']) ?></strong>
        </p>
        <div style="background:rgba(255,255,255,0.1);border-radius:50px;padding:4px;max-width:400px;">
            <div style="height:8px;border-radius:50px;background:linear-gradient(90deg,var(--gold),var(--gold-light));width:<?= $progress_pct ?>%;transition:width 0.8s;"></div>
        </div>
        <p style="color:rgba(255,255,255,0.5);font-size:12px;margin-top:8px;"><?= $progress_pct ?>% Course Completed — <?= $completed ?> of <?= $total_sub ?> lessons</p>
    </div>
</div>

<!-- Stats Row -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">📖</div>
        <div class="stat-value"><?= $completed ?></div>
        <div class="stat-label">Lessons Completed</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">📝</div>
        <div class="stat-value"><?= $pending_assign ?></div>
        <div class="stat-label">Pending Assignments</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">🎯</div>
        <div class="stat-value"><?= count($upcoming_exams) ?></div>
        <div class="stat-label">Available Exams</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">📊</div>
        <div class="stat-value"><?= $progress_pct ?>%</div>
        <div class="stat-label">Overall Progress</div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:24px;">

    <!-- Recent Assignments -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">📝 Recent Assignments</span>
            <a href="assignments.php" class="btn-gold">View All</a>
        </div>
        <?php if (empty($recent_assignments)): ?>
        <p style="color:var(--text-muted);font-size:13px;">No assignments yet.</p>
        <?php else: ?>
        <?php foreach ($recent_assignments as $a): ?>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 0;border-bottom:1px solid #f1f5f9;">
            <div>
                <div style="font-size:14px;font-weight:600;color:var(--navy);margin-bottom:3px;"><?= htmlspecialchars($a['title']) ?></div>
                <div style="font-size:11px;color:var(--text-muted);">Due: <?= date('M j, Y', strtotime($a['deadline'])) ?></div>
            </div>
            <?php if ($a['submitted_at']): ?>
                <?php if ($a['is_graded']): ?>
                    <span class="badge badge-success">Graded: <?= $a['grade'] ?>%</span>
                <?php else: ?>
                    <span class="badge badge-info">Submitted</span>
                <?php endif; ?>
            <?php else: ?>
                <span class="badge badge-danger">Pending</span>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Upcoming Exams -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">🎯 Available Exams</span>
            <a href="exams.php" class="btn-gold">View All</a>
        </div>
        <?php if (empty($upcoming_exams)): ?>
        <p style="color:var(--text-muted);font-size:13px;">No exams available yet.</p>
        <?php else: ?>
        <?php foreach ($upcoming_exams as $e): ?>
        <div style="padding:14px 0;border-bottom:1px solid #f1f5f9;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;">
                <div style="font-size:14px;font-weight:600;color:var(--navy);"><?= htmlspecialchars($e['title']) ?></div>
                <span class="badge badge-gold"><?= $e['duration_minutes'] ?> min</span>
            </div>
            <div style="font-size:12px;color:var(--text-muted);"><?= htmlspecialchars(substr($e['description'],0,60)) ?>...</div>
            <a href="take_exam.php?id=<?= $e['id'] ?>" class="btn-gold" style="margin-top:10px;font-size:11px;padding:6px 16px;">Take Exam</a>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:24px;">
    <!-- Activity Feed -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">📊 Recent Activity</span>
        </div>
        <?php if (empty($recent_progress)): ?>
        <p style="color:var(--text-muted);font-size:13px;">No activity yet. <a href="courses.php" style="color:var(--gold);">Start your first lesson →</a></p>
        <?php else: ?>
        <?php foreach ($recent_progress as $p): ?>
        <div style="display:flex;align-items:center;gap:14px;padding:12px 0;border-bottom:1px solid #f8fafc;">
            <div style="width:36px;height:36px;background:rgba(201,169,110,0.15);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;">✅</div>
            <div style="flex:1;">
                <div style="font-size:13px;font-weight:600;color:var(--navy);"><?= htmlspecialchars($p['sub_title']) ?></div>
                <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($p['ch_title']) ?> • <?= $p['completed_at'] ? date('M j, Y', strtotime($p['completed_at'])) : 'In progress' ?></div>
            </div>
            <?php if ($p['quiz_passed']): ?><span class="badge badge-success">Quiz ✓</span><?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Next Meeting -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">🎥 Next Meeting</span>
        </div>
        <?php if ($next_meeting): ?>
        <div style="background:linear-gradient(135deg,rgba(201,169,110,0.1),rgba(201,169,110,0.05));border:1px solid var(--border);border-radius:12px;padding:20px;">
            <div style="font-size:16px;font-weight:700;color:var(--navy);margin-bottom:8px;"><?= htmlspecialchars($next_meeting['title']) ?></div>
            <div style="font-size:13px;color:var(--text-muted);margin-bottom:16px;">📅 <?= date('M j, Y g:i A', strtotime($next_meeting['meeting_date'])) ?></div>
            <a href="<?= htmlspecialchars($next_meeting['meeting_link']) ?>" target="_blank" class="btn-gold" style="width:100%;justify-content:center;">Join Session 🔗</a>
        </div>
        <?php else: ?>
        <p style="color:var(--text-muted);font-size:13px;">No upcoming meetings scheduled.</p>
        <a href="meetings.php" style="color:var(--gold);font-size:13px;">View all meetings →</a>
        <?php endif; ?>

        <div style="margin-top:20px;">
            <p style="font-size:12px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:var(--text-muted);margin-bottom:12px;">Quick Links</p>
            <a href="courses.php" style="display:flex;align-items:center;gap:8px;padding:10px 0;border-bottom:1px solid #f1f5f9;color:var(--navy);text-decoration:none;font-size:13px;"><span>📖</span> Continue Learning</a>
            <a href="library.php" style="display:flex;align-items:center;gap:8px;padding:10px 0;border-bottom:1px solid #f1f5f9;color:var(--navy);text-decoration:none;font-size:13px;"><span>📚</span> Browse Library</a>
            <a href="exams.php" style="display:flex;align-items:center;gap:8px;padding:10px 0;color:var(--navy);text-decoration:none;font-size:13px;"><span>🎯</span> Practice Exams</a>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
