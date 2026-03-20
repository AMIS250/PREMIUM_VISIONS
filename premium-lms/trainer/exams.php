<?php
require_once '../includes/config.php';
include 'header.php';
$trainer_id = $_SESSION['trainer_id'];
$course_id  = $trainer['course_id'];
$success = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_exam') {
        $title = sanitize($_POST['title'] ?? '');
        $desc  = sanitize($_POST['description'] ?? '');
        $dur   = (int)($_POST['duration_minutes'] ?? 60);
        $pass  = (int)($_POST['pass_percentage'] ?? 60);
        if ($title) {
            $stmt = $db->prepare("INSERT INTO exams (trainer_id, course_id, title, description, duration_minutes, pass_percentage) VALUES (?,?,?,?,?,?)");
            $stmt->bind_param('iissii', $trainer_id, $course_id, $title, $desc, $dur, $pass);
            $stmt->execute();
            $exam_id = $db->insert_id;

            // Add questions
            foreach (($_POST['question'] ?? []) as $qi => $q) {
                if (!$q) continue;
                $qa    = sanitize($_POST['opt_a'][$qi] ?? '');
                $qb    = sanitize($_POST['opt_b'][$qi] ?? '');
                $qc    = sanitize($_POST['opt_c'][$qi] ?? '');
                $qd    = sanitize($_POST['opt_d'][$qi] ?? '');
                $qcorr = sanitize($_POST['correct'][$qi] ?? 'a');
                $stmt2 = $db->prepare("INSERT INTO exam_questions (exam_id, question, option_a, option_b, option_c, option_d, correct_option, order_num) VALUES (?,?,?,?,?,?,?,?)");
                $stmt2->bind_param('issssssi', $exam_id, $q, $qa, $qb, $qc, $qd, $qcorr, $qi);
                $stmt2->execute();
            }
            $success = 'Exam created!';
        }
    } elseif ($action === 'publish_exam') {
        $eid = (int)$_POST['exam_id'];
        $pub = (int)$_POST['published'];
        $db->query("UPDATE exams SET is_published=$pub WHERE id=$eid AND trainer_id=$trainer_id");
        if ($pub) {
            $students = $db->query("SELECT id FROM students WHERE course_id=$course_id AND is_verified=1")->fetch_all(MYSQLI_ASSOC);
            $exam_title = $db->query("SELECT title FROM exams WHERE id=$eid")->fetch_assoc()['title'];
            foreach ($students as $s) createNotification($db, 'student', $s['id'], "New exam available: '$exam_title'", '../student/exams.php');
        }
        $success = 'Exam ' . ($pub ? 'published!' : 'unpublished.');
    } elseif ($action === 'delete_exam') {
        $eid = (int)$_POST['exam_id'];
        $db->query("DELETE FROM exams WHERE id=$eid AND trainer_id=$trainer_id");
        $success = 'Exam deleted.';
    }
}

$exams = $db->query("SELECT e.*, COUNT(DISTINCT eq.id) as q_count, COUNT(DISTINCT ea.id) as attempt_count FROM exams e LEFT JOIN exam_questions eq ON e.id=eq.exam_id LEFT JOIN exam_attempts ea ON e.id=ea.exam_id WHERE e.trainer_id=$trainer_id GROUP BY e.id ORDER BY e.created_at DESC")->fetch_all(MYSQLI_ASSOC);
$show_new = isset($_GET['new']);
?>

<div class="section-title">Exam Management</div>
<div class="section-sub">Create and publish timed multiple-choice exams for your students</div>

<?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

<?php if ($show_new): ?>
<div class="card" style="margin-bottom:24px;">
    <div class="card-header"><span class="card-title">➕ Create New Exam</span></div>
    <form method="POST" id="exam-form">
        <input type="hidden" name="action" value="create_exam">
        <div style="display:grid;grid-template-columns:2fr 1fr 1fr;gap:16px;">
            <div class="form-group"><label>Exam Title</label><input type="text" name="title" required placeholder="e.g. Mid-Term Exam"></div>
            <div class="form-group"><label>Duration (minutes)</label><input type="number" name="duration_minutes" value="60" min="5"></div>
            <div class="form-group"><label>Pass % (0-100)</label><input type="number" name="pass_percentage" value="60" min="0" max="100"></div>
        </div>
        <div class="form-group"><label>Description</label><textarea name="description" rows="3" placeholder="Exam description and instructions..."></textarea></div>

        <h4 style="font-family:'Cormorant Garamond',serif;font-size:20px;color:var(--navy);margin:20px 0 14px;">Questions</h4>
        <div id="q-container"></div>
        <button type="button" onclick="addQuestion()" class="btn-outline" style="margin-bottom:20px;">+ Add Question</button>
        <div><button type="submit" class="btn-gold">Create Exam ✦</button> <a href="exams.php" class="btn-outline">Cancel</a></div>
    </form>
</div>
<?php else: ?>
<div style="margin-bottom:20px;"><a href="?new=1" class="btn-gold">+ Create New Exam</a></div>
<?php endif; ?>

<?php foreach ($exams as $e): ?>
<div class="card" style="margin-bottom:20px;">
    <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:16px;">
        <div>
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                <h3 style="font-family:'Cormorant Garamond',serif;font-size:22px;color:var(--navy);"><?= htmlspecialchars($e['title']) ?></h3>
                <span class="badge <?= $e['is_published'] ? 'badge-success' : 'badge-danger' ?>"><?= $e['is_published'] ? 'Published' : 'Draft' ?></span>
            </div>
            <p style="font-size:13px;color:var(--text-muted);"><?= $e['q_count'] ?> questions · <?= $e['duration_minutes'] ?> min · Pass: <?= $e['pass_percentage'] ?>%</p>
        </div>
        <div style="display:flex;align-items:center;gap:10px;">
            <div style="text-align:center;padding:0 16px;border-right:1px solid #f1f5f9;">
                <div style="font-family:'Cormorant Garamond',serif;font-size:28px;font-weight:700;color:var(--navy);"><?= $e['attempt_count'] ?></div>
                <div style="font-size:11px;color:var(--text-muted);">attempts</div>
            </div>
            <form method="POST" style="display:inline;">
                <input type="hidden" name="action" value="publish_exam">
                <input type="hidden" name="exam_id" value="<?= $e['id'] ?>">
                <input type="hidden" name="published" value="<?= $e['is_published'] ? 0 : 1 ?>">
                <button type="submit" class="btn-gold" style="font-size:11px;padding:7px 14px;"><?= $e['is_published'] ? 'Unpublish' : 'Publish' ?></button>
            </form>
            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this exam?')">
                <input type="hidden" name="action" value="delete_exam">
                <input type="hidden" name="exam_id" value="<?= $e['id'] ?>">
                <button type="submit" class="btn-danger">🗑</button>
            </form>
        </div>
    </div>
    <?php if ($e['attempt_count'] > 0): ?>
    <div>
        <button onclick="toggleResults(<?= $e['id'] ?>)" class="btn-outline" style="font-size:11px;padding:7px 14px;">📊 View Results</button>
        <div id="results-<?= $e['id'] ?>" style="display:none;margin-top:16px;">
            <?php
            $attempts = $db->query("SELECT ea.*, st.first_name, st.last_name FROM exam_attempts ea JOIN students st ON ea.student_id=st.id WHERE ea.exam_id={$e['id']} ORDER BY ea.submitted_at DESC")->fetch_all(MYSQLI_ASSOC);
            ?>
            <div class="table-wrap">
            <table>
                <thead><tr><th>Student</th><th>Score</th><th>%</th><th>Result</th><th>Date</th></tr></thead>
                <tbody>
                <?php foreach ($attempts as $a): ?>
                <tr>
                    <td style="font-weight:600;"><?= htmlspecialchars($a['first_name'].' '.$a['last_name']) ?></td>
                    <td><?= $a['score'] ?>/<?= $a['total_questions'] ?></td>
                    <td><?= round($a['percentage']) ?>%</td>
                    <td><span class="badge <?= $a['passed']?'badge-success':'badge-danger' ?>"><?= $a['passed']?'Passed':'Failed' ?></span></td>
                    <td style="font-size:12px;color:var(--text-muted);"><?= date('M j, Y', strtotime($a['started_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endforeach; ?>

<script>
function toggleResults(id){const el=document.getElementById('results-'+id);el.style.display=el.style.display==='none'?'block':'none';}
let qc=0;
function addQuestion(){
    const i=qc++;
    const html=`<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:20px;margin-bottom:14px;">
        <div class="form-group"><label>Question ${i+1}</label><input type="text" name="question[]" required placeholder="Enter question..."></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <div class="form-group"><label>Option A</label><input type="text" name="opt_a[]" required></div>
            <div class="form-group"><label>Option B</label><input type="text" name="opt_b[]" required></div>
            <div class="form-group"><label>Option C</label><input type="text" name="opt_c[]"></div>
            <div class="form-group"><label>Option D</label><input type="text" name="opt_d[]"></div>
        </div>
        <div class="form-group"><label>Correct Answer</label>
        <select name="correct[]"><option value="a">A</option><option value="b">B</option><option value="c">C</option><option value="d">D</option></select></div>
    </div>`;
    document.getElementById('q-container').insertAdjacentHTML('beforeend',html);
}
// Auto-add first question
if(document.getElementById('q-container')) addQuestion();
</script>
<?php include 'footer.php'; ?>
