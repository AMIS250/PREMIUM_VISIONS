<?php
require_once '../includes/config.php';
include 'header.php';
$success = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_trainer'])) {
        $id = (int)$_POST['trainer_id'];
        $db->query("DELETE FROM trainers WHERE id=$id");
        $success = 'Trainer removed from the system.';
    }
}

$trainers = $db->query("SELECT t.*, c.name as course_name FROM trainers t LEFT JOIN courses c ON t.course_id=c.id ORDER BY t.created_at DESC")->fetch_all(MYSQLI_ASSOC);
?>
<div class="section-title">Trainer Management</div>
<div class="section-sub">View and manage all registered trainers</div>
<?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

<div class="card">
    <div class="card-header">
        <span class="card-title">All Trainers (<?= count($trainers) ?>)</span>
        <a href="codes.php" class="btn-gold">+ Generate Signup Code</a>
    </div>
    <?php if (empty($trainers)): ?>
    <p style="color:var(--text-muted);">No trainers registered yet.</p>
    <?php else: ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Course</th><th>Status</th><th>Joined</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($trainers as $i => $t): ?>
        <tr>
            <td style="color:var(--text-muted);"><?= $i+1 ?></td>
            <td>
                <div style="display:flex;align-items:center;gap:10px;">
                    <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,#7c3aed,#a855f7);display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:14px;"><?= strtoupper(substr($t['first_name'],0,1)) ?></div>
                    <strong><?= htmlspecialchars($t['first_name'].' '.$t['last_name']) ?></strong>
                </div>
            </td>
            <td style="color:var(--text-muted);"><?= htmlspecialchars($t['email']) ?></td>
            <td style="color:var(--text-muted);"><?= htmlspecialchars($t['phone'] ?: '—') ?></td>
            <td><?= htmlspecialchars($t['course_name'] ?? '—') ?></td>
            <td><span class="badge <?= $t['is_verified']?'badge-success':'badge-danger' ?>"><?= $t['is_verified']?'Verified':'Unverified' ?></span></td>
            <td style="color:var(--text-muted);font-size:12px;"><?= date('M j, Y', strtotime($t['created_at'])) ?></td>
            <td>
                <form method="POST" onsubmit="return confirm('Remove this trainer? This cannot be undone.')">
                    <input type="hidden" name="trainer_id" value="<?= $t['id'] ?>">
                    <button type="submit" name="delete_trainer" class="btn-danger" style="font-size:11px;padding:5px 12px;">Remove</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>
<?php include 'footer.php'; ?>
