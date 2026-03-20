<?php
require_once '../includes/config.php';
include 'header.php';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_student'])) {
    $id = (int)$_POST['student_id'];
    $db->query("DELETE FROM students WHERE id=$id");
    $success = 'Student removed.';
}

$students = $db->query("SELECT s.*, c.name as course_name FROM students s LEFT JOIN courses c ON s.course_id=c.id ORDER BY s.last_name, s.first_name")->fetch_all(MYSQLI_ASSOC);
?>
<div class="section-title">Student Management</div>
<div class="section-sub">View and manage all registered students</div>
<?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
<div class="card">
    <div class="card-header"><span class="card-title">All Students (<?= count($students) ?>)</span></div>
    <div class="table-wrap">
    <table>
        <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Course</th><th>Status</th><th>Joined</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($students as $i => $s): ?>
        <tr>
            <td style="color:var(--text-muted);"><?= $i+1 ?></td>
            <td>
                <div style="display:flex;align-items:center;gap:10px;">
                    <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--gold),var(--gold-light));display:flex;align-items:center;justify-content:center;font-weight:700;color:var(--navy);font-size:14px;"><?= strtoupper(substr($s['first_name'],0,1)) ?></div>
                    <strong><?= htmlspecialchars($s['first_name'].' '.$s['last_name']) ?></strong>
                </div>
            </td>
            <td style="color:var(--text-muted);"><?= htmlspecialchars($s['email']) ?></td>
            <td><?= htmlspecialchars($s['course_name'] ?? '—') ?></td>
            <td><span class="badge <?= $s['is_verified']?'badge-success':'badge-danger' ?>"><?= $s['is_verified']?'Verified':'Unverified' ?></span></td>
            <td style="color:var(--text-muted);font-size:12px;"><?= date('M j, Y', strtotime($s['created_at'])) ?></td>
            <td>
                <form method="POST" onsubmit="return confirm('Remove this student permanently?')">
                    <input type="hidden" name="student_id" value="<?= $s['id'] ?>">
                    <button type="submit" name="delete_student" class="btn-danger" style="font-size:11px;padding:5px 12px;">Remove</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php include 'footer.php'; ?>
