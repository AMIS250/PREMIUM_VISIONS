<?php
require_once '../includes/config.php';
include 'header.php';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_course'])) {
        $name = sanitize($_POST['name'] ?? '');
        $desc = sanitize($_POST['description'] ?? '');
        if ($name) {
            $stmt = $db->prepare("INSERT INTO courses (name, description) VALUES (?,?)");
            $stmt->bind_param('ss', $name, $desc);
            $stmt->execute();
            $success = 'Course added!';
        }
    } elseif (isset($_POST['delete_course'])) {
        $id = (int)$_POST['course_id'];
        $db->query("DELETE FROM courses WHERE id=$id");
        $success = 'Course deleted.';
    }
}

$courses = $db->query("SELECT c.*, COUNT(DISTINCT s.id) as student_count, COUNT(DISTINCT t.id) as trainer_count FROM courses c LEFT JOIN students s ON c.id=s.course_id AND s.is_verified=1 LEFT JOIN trainers t ON c.id=t.course_id AND t.is_verified=1 GROUP BY c.id ORDER BY c.name")->fetch_all(MYSQLI_ASSOC);
?>
<div class="section-title">Course Management</div>
<div class="section-sub">Add and remove courses available on the platform</div>
<?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

<div class="card" style="margin-bottom:24px;">
    <div class="card-header"><span class="card-title">➕ Add New Course</span></div>
    <form method="POST">
        <input type="hidden" name="add_course" value="1">
        <div style="display:grid;grid-template-columns:2fr 1fr;gap:16px;align-items:end;">
            <div class="form-group" style="margin:0"><label>Course Name</label><input type="text" name="name" required placeholder="e.g. Machine Learning"></div>
            <button type="submit" class="btn-gold" style="height:44px;">Add Course</button>
        </div>
        <div class="form-group" style="margin-top:14px"><label>Description</label><input type="text" name="description" placeholder="Brief description..."></div>
    </form>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">All Courses (<?= count($courses) ?>)</span></div>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Course</th><th>Description</th><th>Students</th><th>Trainers</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($courses as $c): ?>
        <tr>
            <td style="font-weight:600;color:var(--navy);"><?= htmlspecialchars($c['name']) ?></td>
            <td style="color:var(--text-muted);font-size:12px;"><?= htmlspecialchars(substr($c['description'],0,60)) ?>...</td>
            <td><span class="badge badge-info"><?= $c['student_count'] ?></span></td>
            <td><span class="badge <?= $c['trainer_count']>0?'badge-success':'badge-danger' ?>"><?= $c['trainer_count'] ?></span></td>
            <td>
                <form method="POST" onsubmit="return confirm('Delete this course? Students and trainers will lose their course assignment.')">
                    <input type="hidden" name="course_id" value="<?= $c['id'] ?>">
                    <button type="submit" name="delete_course" class="btn-danger" style="font-size:11px;padding:5px 12px;">Delete</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php include 'footer.php'; ?>
