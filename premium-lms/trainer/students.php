<?php
require_once '../includes/config.php';
include 'header.php';
$course_id = $trainer['course_id'];

// Excel export
if (isset($_GET['export'])) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="students_'.date('Y-m-d').'.xls"');
    echo "<table border='1'>
    <tr><th>First Name</th><th>Last Name</th><th>Email</th><th>Enrolled Date</th><th>Lessons Completed</th></tr>";
    $students = $db->query("SELECT s.*, (SELECT COUNT(*) FROM student_progress WHERE student_id=s.id AND is_completed=1) as completed FROM students s WHERE s.course_id=$course_id AND s.is_verified=1 ORDER BY s.last_name, s.first_name")->fetch_all(MYSQLI_ASSOC);
    foreach ($students as $s) {
        echo "<tr><td>{$s['first_name']}</td><td>{$s['last_name']}</td><td>{$s['email']}</td><td>".date('Y-m-d',strtotime($s['created_at']))."</td><td>{$s['completed']}</td></tr>";
    }
    echo "</table>";
    exit;
}

$students = $db->query("SELECT s.*, 
    (SELECT COUNT(*) FROM student_progress WHERE student_id=s.id AND is_completed=1) as completed,
    (SELECT COUNT(*) FROM assignment_submissions WHERE student_id=s.id) as submissions
    FROM students s WHERE s.course_id=$course_id AND s.is_verified=1 ORDER BY s.last_name, s.first_name")->fetch_all(MYSQLI_ASSOC);
$total_sub = $db->query("SELECT COUNT(*) as c FROM subchapters sc JOIN chapters ch ON sc.chapter_id=ch.id WHERE ch.course_id=$course_id AND ch.is_published=1 AND sc.is_published=1")->fetch_assoc()['c'];
?>

<div class="section-title">My Students</div>
<div class="section-sub">All students enrolled in your course — sorted alphabetically</div>

<div class="card-header" style="margin-bottom:20px;">
    <div style="font-size:14px;color:var(--text-muted);"><strong style="color:var(--navy);font-size:20px;"><?= count($students) ?></strong> students enrolled</div>
    <a href="?export=1" class="btn-gold">⬇ Export to Excel</a>
</div>

<?php if (empty($students)): ?>
<div class="card" style="text-align:center;padding:60px;">
    <div style="font-size:60px;margin-bottom:16px;">👥</div>
    <h3 style="font-family:'Cormorant Garamond',serif;font-size:24px;color:var(--navy);margin-bottom:8px;">No Students Yet</h3>
    <p style="color:var(--text-muted);">Students will appear here once they register and verify their accounts.</p>
</div>
<?php else: ?>
<div class="card">
    <div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Student</th>
                <th>Email</th>
                <th>Progress</th>
                <th>Submissions</th>
                <th>Enrolled</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($students as $i => $s): ?>
        <?php $pct = $total_sub > 0 ? round(($s['completed']/$total_sub)*100) : 0; ?>
        <tr>
            <td style="color:var(--text-muted);"><?= $i+1 ?></td>
            <td>
                <div style="display:flex;align-items:center;gap:10px;">
                    <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--gold),var(--gold-light));display:flex;align-items:center;justify-content:center;font-weight:700;color:var(--navy);font-size:14px;flex-shrink:0;"><?= strtoupper(substr($s['first_name'],0,1)) ?></div>
                    <div>
                        <div style="font-weight:600;color:var(--navy);"><?= htmlspecialchars($s['first_name'].' '.$s['last_name']) ?></div>
                    </div>
                </div>
            </td>
            <td style="color:var(--text-muted);"><?= htmlspecialchars($s['email']) ?></td>
            <td style="min-width:140px;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <div class="progress-wrap" style="flex:1;"><div class="progress-fill" style="width:<?= $pct ?>%"></div></div>
                    <span style="font-size:11px;font-weight:600;color:var(--navy);min-width:35px;"><?= $pct ?>%</span>
                </div>
                <div style="font-size:10px;color:var(--text-muted);"><?= $s['completed'] ?>/<?= $total_sub ?> lessons</div>
            </td>
            <td><span class="badge badge-info"><?= $s['submissions'] ?> submitted</span></td>
            <td style="color:var(--text-muted);font-size:12px;"><?= date('M j, Y', strtotime($s['created_at'])) ?></td>
            <td>
                <a href="messages.php?student=<?= $s['id'] ?>" class="btn-gold" style="font-size:10px;padding:6px 12px;">Message</a>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>

<!-- Not completed report -->
<div class="card" style="margin-top:24px;">
    <div class="card-header">
        <span class="card-title">⚠️ Students Behind Schedule</span>
    </div>
    <?php
    $behind = array_filter($students, fn($s) => ($total_sub > 0 && $s['completed'] < $total_sub * 0.5));
    if (empty($behind)): ?>
    <p style="color:#059669;font-size:13px;">✅ All students are on track!</p>
    <?php else: ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Student</th><th>Progress</th><th>Missing</th></tr></thead>
        <tbody>
        <?php foreach ($behind as $s): ?>
        <tr>
            <td style="font-weight:600;"><?= htmlspecialchars($s['first_name'].' '.$s['last_name']) ?></td>
            <td><?= $s['completed'] ?>/<?= $total_sub ?> lessons</td>
            <td><span class="badge badge-danger"><?= $total_sub - $s['completed'] ?> remaining</span></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>
<?php include 'footer.php'; ?>
