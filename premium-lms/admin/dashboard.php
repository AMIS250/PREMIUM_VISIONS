<?php
require_once '../includes/config.php';
include 'header.php';

$total_students = $db->query("SELECT COUNT(*) as c FROM students WHERE is_verified=1")->fetch_assoc()['c'];
$total_trainers = $db->query("SELECT COUNT(*) as c FROM trainers WHERE is_verified=1")->fetch_assoc()['c'];
$total_courses  = $db->query("SELECT COUNT(*) as c FROM courses")->fetch_assoc()['c'];
$total_codes    = $db->query("SELECT COUNT(*) as c FROM trainer_codes WHERE is_used=0")->fetch_assoc()['c'];

$per_course = $db->query("SELECT c.name, COUNT(s.id) as students, COUNT(t.id) as trainers FROM courses c LEFT JOIN students s ON c.id=s.course_id AND s.is_verified=1 LEFT JOIN trainers t ON c.id=t.course_id AND t.is_verified=1 GROUP BY c.id ORDER BY students DESC")->fetch_all(MYSQLI_ASSOC);
$recent_trainers = $db->query("SELECT t.*, c.name as course_name FROM trainers t LEFT JOIN courses c ON t.course_id=c.id ORDER BY t.created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
$recent_students = $db->query("SELECT s.*, c.name as course_name FROM students s LEFT JOIN courses c ON s.course_id=c.id ORDER BY s.created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
?>

<div style="background:linear-gradient(135deg,#0a0a1a 0%,#1a1a2e 100%);border-radius:20px;padding:36px 40px;margin-bottom:28px;position:relative;overflow:hidden;">
    <div style="position:absolute;right:-20px;top:-20px;width:200px;height:200px;background:radial-gradient(circle,rgba(201,169,110,0.15),transparent 70%);border-radius:50%;"></div>
    <div style="position:relative;z-index:1;">
        <p style="color:var(--gold);font-size:12px;letter-spacing:3px;text-transform:uppercase;margin-bottom:8px;">System Administrator</p>
        <h2 style="font-family:'Cormorant Garamond',serif;font-size:36px;color:#fff;margin-bottom:8px;">Platform Overview ✦</h2>
        <p style="color:rgba(255,255,255,0.5);font-size:14px;">Full control over the Aspire Visions Learning Management System</p>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card"><div class="stat-icon">🎓</div><div class="stat-value"><?= $total_students ?></div><div class="stat-label">Total Students</div></div>
    <div class="stat-card"><div class="stat-icon">📚</div><div class="stat-value"><?= $total_trainers ?></div><div class="stat-label">Active Trainers</div></div>
    <div class="stat-card"><div class="stat-icon">📖</div><div class="stat-value"><?= $total_courses ?></div><div class="stat-label">Courses</div></div>
    <div class="stat-card"><div class="stat-icon">🔑</div><div class="stat-value"><?= $total_codes ?></div><div class="stat-label">Available Codes</div></div>
</div>

<!-- Per-course breakdown -->
<div class="card" style="margin-bottom:24px;">
    <div class="card-header"><span class="card-title">📊 Enrollment by Course</span><a href="courses.php" class="btn-gold">Manage Courses</a></div>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Course</th><th>Students</th><th>Trainers</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($per_course as $c): ?>
        <tr>
            <td style="font-weight:600;color:var(--navy);"><?= htmlspecialchars($c['name']) ?></td>
            <td><span style="font-family:'Cormorant Garamond',serif;font-size:22px;font-weight:700;color:var(--navy);"><?= $c['students'] ?></span></td>
            <td><span style="font-family:'Cormorant Garamond',serif;font-size:22px;font-weight:700;color:var(--navy);"><?= $c['trainers'] ?></span></td>
            <td><span class="badge <?= $c['trainers']>0?'badge-success':'badge-danger' ?>"><?= $c['trainers']>0?'Has Trainer':'No Trainer' ?></span></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">
    <div class="card">
        <div class="card-header"><span class="card-title">📚 Recent Trainers</span><a href="trainers.php" class="btn-gold">View All</a></div>
        <?php foreach ($recent_trainers as $t): ?>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid #f1f5f9;">
            <div>
                <div style="font-size:13px;font-weight:600;color:var(--navy);"><?= htmlspecialchars($t['first_name'].' '.$t['last_name']) ?></div>
                <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($t['course_name'] ?? '') ?></div>
            </div>
            <span class="badge <?= $t['is_verified']?'badge-success':'badge-danger' ?>"><?= $t['is_verified']?'Verified':'Pending' ?></span>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="card">
        <div class="card-header"><span class="card-title">🎓 Recent Students</span><a href="students.php" class="btn-gold">View All</a></div>
        <?php foreach ($recent_students as $s): ?>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid #f1f5f9;">
            <div>
                <div style="font-size:13px;font-weight:600;color:var(--navy);"><?= htmlspecialchars($s['first_name'].' '.$s['last_name']) ?></div>
                <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($s['course_name'] ?? '') ?></div>
            </div>
            <span class="badge <?= $s['is_verified']?'badge-success':'badge-danger' ?>"><?= $s['is_verified']?'Verified':'Pending' ?></span>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<div style="margin-top:24px;display:flex;gap:12px;flex-wrap:wrap;">
    <a href="codes.php" class="btn-gold">🔑 Generate Trainer Code</a>
    <a href="courses.php" class="btn-gold">+ Add Course</a>
    <a href="trainers.php" class="btn-outline">Manage Trainers</a>
    <a href="students.php" class="btn-outline">Manage Students</a>
</div>
<?php include 'footer.php'; ?>
