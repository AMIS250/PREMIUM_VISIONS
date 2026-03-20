<?php
require_once '../includes/config.php';
include 'header.php';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['generate_code'])) {
        $course_id = (int)($_POST['course_id'] ?? 0);
        $count     = min((int)($_POST['count'] ?? 1), 20);
        for ($i = 0; $i < $count; $i++) {
            $code = strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
            $stmt = $db->prepare("INSERT INTO trainer_codes (code, course_id) VALUES (?,?)");
            $stmt->bind_param('si', $code, $course_id);
            $stmt->execute();
        }
        $success = "$count trainer code(s) generated successfully!";
    } elseif (isset($_POST['delete_code'])) {
        $id = (int)$_POST['code_id'];
        $db->query("DELETE FROM trainer_codes WHERE id=$id AND is_used=0");
        $success = 'Code deleted.';
    }
}

$courses = $db->query("SELECT id, name FROM courses ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$codes   = $db->query("SELECT tc.*, c.name as course_name, CONCAT(t.first_name,' ',t.last_name) as used_by_name FROM trainer_codes tc LEFT JOIN courses c ON tc.course_id=c.id LEFT JOIN trainers t ON tc.used_by=t.id ORDER BY tc.created_at DESC")->fetch_all(MYSQLI_ASSOC);
$unused  = array_filter($codes, fn($c) => !$c['is_used']);
$used    = array_filter($codes, fn($c) =>  $c['is_used']);
?>
<div class="section-title">Trainer Signup Codes</div>
<div class="section-sub">Generate and distribute codes to authorize trainer registrations</div>
<?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

<div class="card" style="margin-bottom:24px;">
    <div class="card-header"><span class="card-title">🔑 Generate New Codes</span></div>
    <form method="POST">
        <input type="hidden" name="generate_code" value="1">
        <div style="display:grid;grid-template-columns:2fr 1fr 1fr;gap:16px;align-items:end;">
            <div class="form-group" style="margin:0">
                <label>Link to Course (optional)</label>
                <select name="course_id">
                    <option value="0">— Any Course —</option>
                    <?php foreach ($courses as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0">
                <label>How Many?</label>
                <input type="number" name="count" value="1" min="1" max="20">
            </div>
            <button type="submit" class="btn-gold" style="height:44px;">Generate ✦</button>
        </div>
    </form>
</div>

<!-- Available Codes -->
<div class="card" style="margin-bottom:24px;">
    <div class="card-header">
        <span class="card-title">✅ Available Codes (<?= count($unused) ?>)</span>
        <span class="badge badge-success"><?= count($unused) ?> unused</span>
    </div>
    <?php if (empty($unused)): ?>
    <p style="color:var(--text-muted);font-size:13px;">No available codes. Generate some above.</p>
    <?php else: ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Code</th><th>Course</th><th>Generated</th><th>Copy</th><th>Delete</th></tr></thead>
        <tbody>
        <?php foreach ($unused as $c): ?>
        <tr>
            <td>
                <span style="font-family:monospace;font-size:16px;font-weight:700;color:var(--navy);letter-spacing:3px;background:#f8fafc;padding:6px 14px;border-radius:6px;border:1px solid #e2e8f0;" id="code-<?= $c['id'] ?>"><?= htmlspecialchars($c['code']) ?></span>
            </td>
            <td><?= $c['course_name'] ? htmlspecialchars($c['course_name']) : '<span style="color:var(--text-muted)">Any</span>' ?></td>
            <td style="color:var(--text-muted);font-size:12px;"><?= date('M j, Y', strtotime($c['created_at'])) ?></td>
            <td>
                <button onclick="copyCode('<?= htmlspecialchars($c['code']) ?>', this)" class="btn-gold" style="font-size:11px;padding:6px 14px;">📋 Copy</button>
            </td>
            <td>
                <form method="POST" onsubmit="return confirm('Delete this code?')">
                    <input type="hidden" name="code_id" value="<?= $c['id'] ?>">
                    <button type="submit" name="delete_code" class="btn-danger" style="font-size:11px;padding:5px 10px;">🗑</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>

<!-- Used Codes -->
<?php if (!empty($used)): ?>
<div class="card">
    <div class="card-header">
        <span class="card-title">🔒 Used Codes (<?= count($used) ?>)</span>
        <span class="badge badge-danger"><?= count($used) ?> consumed</span>
    </div>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Code</th><th>Course</th><th>Used By</th><th>Generated</th></tr></thead>
        <tbody>
        <?php foreach ($used as $c): ?>
        <tr>
            <td><span style="font-family:monospace;font-size:14px;color:var(--text-muted);text-decoration:line-through;"><?= htmlspecialchars($c['code']) ?></span></td>
            <td><?= $c['course_name'] ? htmlspecialchars($c['course_name']) : '—' ?></td>
            <td style="font-weight:600;"><?= htmlspecialchars($c['used_by_name'] ?? '—') ?></td>
            <td style="color:var(--text-muted);font-size:12px;"><?= date('M j, Y', strtotime($c['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php endif; ?>

<script>
function copyCode(code, btn) {
    navigator.clipboard.writeText(code).then(() => {
        const orig = btn.textContent;
        btn.textContent = '✓ Copied!';
        btn.style.background = 'linear-gradient(135deg,#10b981,#34d399)';
        setTimeout(() => { btn.textContent = orig; btn.style.background = ''; }, 2000);
    });
}
</script>
<?php include 'footer.php'; ?>
