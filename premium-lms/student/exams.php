<?php
require_once '../includes/config.php';

$student_id = $_SESSION['student_id'] ?? 0;

// Handle full-screen exam taking (no header)
if (isset($_GET['take'])) {
    $exam_id = (int)$_GET['take'];
    $db = getDB();
    requireStudent();
    $exam = $db->query("SELECT * FROM exams WHERE id=$exam_id AND is_published=1")->fetch_assoc();
    if (!$exam) { echo "Exam not found."; exit; }
    $questions = $db->query("SELECT * FROM exam_questions WHERE exam_id=$exam_id ORDER BY order_num, id")->fetch_all(MYSQLI_ASSOC);
    if (empty($questions)) { echo "No questions available."; exit; }
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Exam — <?= htmlspecialchars($exam['title']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--navy:#0a1628;--gold:#c9a96e;--gold-light:#e8c87a;--white:#fff;--text:#1e293b;--text-muted:#64748b;--border:#e2e8f0;}
*{margin:0;padding:0;box-sizing:border-box;}
body{background:#f0f4f8;font-family:'Montserrat',sans-serif;}
.exam-bar{background:var(--navy);padding:0 32px;height:64px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;}
.exam-title{font-family:'Cormorant Garamond',serif;font-size:20px;color:var(--white);}
.timer{font-size:24px;font-weight:700;color:var(--gold);font-family:'Cormorant Garamond',serif;}
.timer.warning{color:#ef4444;animation:blink 1s infinite;}
@keyframes blink{0%,100%{opacity:1}50%{opacity:0.4}}
.exam-body{max-width:900px;margin:0 auto;padding:32px 20px;}
.question-nav{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:28px;}
.q-btn{width:40px;height:40px;border-radius:8px;border:2px solid var(--border);background:var(--white);font-size:13px;font-weight:600;cursor:pointer;transition:all 0.2s;}
.q-btn.answered{background:var(--navy);color:var(--white);border-color:var(--navy);}
.q-btn.current{border-color:var(--gold);color:var(--gold);}
.question-card{background:var(--white);border-radius:16px;padding:36px;box-shadow:0 2px 8px rgba(0,0,0,0.06);margin-bottom:24px;}
.q-number{font-size:12px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--text-muted);margin-bottom:12px;}
.q-text{font-size:17px;font-weight:600;color:var(--navy);margin-bottom:24px;line-height:1.5;}
.option{display:flex;align-items:center;gap:14px;padding:14px 20px;border:2px solid var(--border);border-radius:10px;cursor:pointer;margin-bottom:10px;transition:all 0.2s;}
.option:hover{border-color:var(--gold);background:rgba(201,169,110,0.05);}
.option.selected{border-color:var(--navy);background:rgba(10,22,40,0.05);}
.option input{accent-color:var(--gold);width:18px;height:18px;}
.option label{cursor:pointer;font-size:14px;color:var(--text);}
.nav-btns{display:flex;gap:12px;justify-content:space-between;}
.btn{padding:12px 28px;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;border:none;letter-spacing:1px;text-transform:uppercase;transition:all 0.3s;font-family:'Montserrat',sans-serif;}
.btn-prev{background:#f1f5f9;color:var(--text);}
.btn-next{background:var(--navy);color:var(--white);}
.btn-submit{background:linear-gradient(135deg,var(--gold),var(--gold-light));color:var(--navy);}
.btn:hover{transform:translateY(-1px);box-shadow:0 4px 14px rgba(0,0,0,0.2);}

/* Results modal */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(10,22,40,0.8);z-index:200;align-items:center;justify-content:center;backdrop-filter:blur(6px);}
.modal-overlay.show{display:flex;}
.modal{background:var(--white);border-radius:24px;padding:48px;max-width:700px;width:90%;max-height:85vh;overflow-y:auto;}
.score-circle{width:140px;height:140px;border-radius:50%;border:8px solid var(--gold);display:flex;flex-direction:column;align-items:center;justify-content:center;margin:0 auto 28px;background:linear-gradient(135deg,rgba(201,169,110,0.1),transparent);}
.score-num{font-family:'Cormorant Garamond',serif;font-size:40px;font-weight:700;color:var(--navy);}
.result-item{padding:16px;border-radius:10px;margin-bottom:10px;border:1px solid var(--border);}
.result-item.correct{background:rgba(16,185,129,0.05);border-color:rgba(16,185,129,0.2);}
.result-item.wrong{background:rgba(239,68,68,0.05);border-color:rgba(239,68,68,0.2);}
.pdf-btn{background:linear-gradient(135deg,var(--gold),var(--gold-light));color:var(--navy);border:none;padding:14px 32px;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;letter-spacing:1px;text-transform:uppercase;font-family:'Montserrat',sans-serif;margin-right:10px;}

@media(max-width:600px){
    .exam-bar{padding:0 16px !important;height:56px !important;}
    .exam-title{font-size:16px !important;}
    .timer{font-size:20px !important;}
    .exam-body{padding:16px 12px !important;}
    .question-nav{gap:6px !important;}
    .q-btn{width:36px !important;height:36px !important;font-size:12px !important;}
    .question-card{padding:20px 16px !important;}
    .q-text{font-size:15px !important;}
    .option{padding:10px 14px !important;}
    .nav-btns{flex-wrap:wrap !important;gap:8px !important;}
    .btn{padding:10px 18px !important;font-size:12px !important;}
    .modal{padding:28px 20px !important;}
    .score-circle{width:110px !important;height:110px !important;}
    .score-num{font-size:32px !important;}
}
</style>
</head>
<body>
<div class="exam-bar">
    <div class="exam-title">✦ <?= htmlspecialchars($exam['title']) ?></div>
    <div>
        <span style="color:rgba(255,255,255,0.5);font-size:12px;margin-right:12px;">Time Remaining</span>
        <span class="timer" id="timer">--:--</span>
    </div>
    <div style="color:rgba(255,255,255,0.5);font-size:13px;" id="q-progress">Q 1 of <?= count($questions) ?></div>
</div>

<div class="exam-body">
    <div class="question-nav" id="q-nav">
        <?php foreach ($questions as $i => $q): ?>
        <button class="q-btn <?= $i===0?'current':'' ?>" id="nav-<?= $i ?>" onclick="goTo(<?= $i ?>)"><?= $i+1 ?></button>
        <?php endforeach; ?>
    </div>

    <form id="exam-form">
        <input type="hidden" name="exam_id" value="<?= $exam_id ?>">
        <?php foreach ($questions as $i => $q): ?>
        <div class="question-card" id="q-<?= $i ?>" style="display:<?= $i===0?'block':'none' ?>">
            <div class="q-number">Question <?= $i+1 ?> of <?= count($questions) ?></div>
            <div class="q-text"><?= htmlspecialchars($q['question']) ?></div>
            <?php foreach (['a','b','c','d'] as $opt): ?>
            <?php if ($q['option_'.$opt]): ?>
            <div class="option" id="opt-<?= $i ?>-<?= $opt ?>" onclick="selectOption(<?= $i ?>, '<?= $opt ?>', <?= $q['id'] ?>)">
                <input type="radio" name="q_<?= $q['id'] ?>" value="<?= $opt ?>" id="r-<?= $q['id'] ?>-<?= $opt ?>">
                <label for="r-<?= $q['id'] ?>-<?= $opt ?>"><?= strtoupper($opt) ?>. <?= htmlspecialchars($q['option_'.$opt]) ?></label>
            </div>
            <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>

        <div class="nav-btns">
            <button type="button" class="btn btn-prev" id="prev-btn" onclick="goTo(currentQ-1)" disabled>← Previous</button>
            <button type="button" class="btn btn-next" id="next-btn" onclick="goTo(currentQ+1)">Next →</button>
            <button type="button" class="btn btn-submit" id="submit-btn" style="display:none" onclick="submitExam()">Submit Exam ✦</button>
        </div>
    </form>
</div>

<!-- Results Modal -->
<div class="modal-overlay" id="results-modal">
<div class="modal">
    <h2 style="font-family:'Cormorant Garamond',serif;font-size:32px;color:var(--navy);text-align:center;margin-bottom:8px;">Exam Results</h2>
    <p style="text-align:center;color:var(--text-muted);font-size:13px;margin-bottom:24px;">Here is your performance summary</p>

    <div class="score-circle">
        <span class="score-num" id="final-score">0%</span>
        <span style="font-size:11px;color:var(--text-muted);">Score</span>
    </div>

    <div style="text-align:center;margin-bottom:28px;">
        <div id="pass-fail-badge" style="display:inline-block;padding:8px 24px;border-radius:20px;font-size:13px;font-weight:700;margin-bottom:12px;"></div>
        <p id="score-detail" style="color:var(--text-muted);font-size:14px;"></p>
    </div>

    <div id="results-list" style="margin-bottom:28px;"></div>

    <div style="text-align:center;">
        <button class="pdf-btn" onclick="downloadPDF()">⬇ Download PDF Results</button>
        <button class="pdf-btn" style="background:var(--navy);color:var(--white);" onclick="window.location='exams.php'">← Back to Exams</button>
    </div>
</div>
</div>

<script>
const questions = <?= json_encode($questions) ?>;
const duration = <?= $exam['duration_minutes'] * 60 ?>;
let currentQ = 0;
let answers = {};
let timeLeft = duration;
let examSubmitted = false;

// Timer
const timerEl = document.getElementById('timer');
const timerInterval = setInterval(() => {
    timeLeft--;
    const m = Math.floor(timeLeft/60).toString().padStart(2,'0');
    const s = (timeLeft%60).toString().padStart(2,'0');
    timerEl.textContent = m+':'+s;
    if (timeLeft <= 300) timerEl.classList.add('warning');
    if (timeLeft <= 0) { clearInterval(timerInterval); submitExam(); }
}, 1000);

function goTo(idx) {
    if (idx < 0 || idx >= questions.length) return;
    document.getElementById('q-'+currentQ).style.display = 'none';
    document.getElementById('nav-'+currentQ).classList.remove('current');
    currentQ = idx;
    document.getElementById('q-'+currentQ).style.display = 'block';
    document.getElementById('nav-'+currentQ).classList.add('current');
    document.getElementById('q-progress').textContent = 'Q '+(currentQ+1)+' of '+questions.length;
    document.getElementById('prev-btn').disabled = currentQ === 0;

    if (currentQ === questions.length - 1) {
        document.getElementById('next-btn').style.display = 'none';
        document.getElementById('submit-btn').style.display = 'inline-block';
    } else {
        document.getElementById('next-btn').style.display = 'inline-block';
        document.getElementById('submit-btn').style.display = 'none';
    }
}

function selectOption(qIdx, opt, qid) {
    document.querySelectorAll('[id^="opt-'+qIdx+'"]').forEach(el => el.classList.remove('selected'));
    document.getElementById('opt-'+qIdx+'-'+opt).classList.add('selected');
    document.getElementById('r-'+qid+'-'+opt).checked = true;
    answers[qid] = opt;
    document.getElementById('nav-'+qIdx).classList.add('answered');
}

async function submitExam() {
    if (examSubmitted) return;
    examSubmitted = true;
    clearInterval(timerInterval);

    const formData = new FormData(document.getElementById('exam-form'));
    formData.append('submit_exam', '1');

    const resp = await fetch('../api/submit_exam.php', {method:'POST', body:formData});
    const data = await resp.json();

    // Show results
    const pct = data.percentage;
    document.getElementById('final-score').textContent = pct+'%';
    const badge = document.getElementById('pass-fail-badge');
    badge.textContent = data.passed ? '✅ PASSED' : '❌ FAILED';
    badge.style.background = data.passed ? 'rgba(16,185,129,0.15)' : 'rgba(239,68,68,0.15)';
    badge.style.color = data.passed ? '#059669' : '#dc2626';
    document.getElementById('score-detail').textContent = `You answered ${data.score} out of ${data.total} questions correctly`;

    let html = '';
    data.details.forEach((d, i) => {
        const cls = d.correct ? 'correct' : 'wrong';
        html += `<div class="result-item ${cls}">
            <div style="font-size:13px;font-weight:600;margin-bottom:6px;">${i+1}. ${d.question}</div>
            <div style="font-size:12px;margin-bottom:3px;">Your answer: <strong>${d.your_answer ? d.your_answer.toUpperCase()+'. '+d.your_text : 'Not answered'}</strong></div>
            ${!d.correct ? `<div style="font-size:12px;color:#059669;">Correct: <strong>${d.correct_option.toUpperCase()}. ${d.correct_text}</strong></div>` : ''}
        </div>`;
    });
    document.getElementById('results-list').innerHTML = html;
    document.getElementById('results-modal').classList.add('show');

    // Store for PDF
    window.examData = data;
}

function downloadPDF() {
    const d = window.examData;
    const w = window.open('', '_blank');
    w.document.write(`<!DOCTYPE html><html><head><title>Exam Results</title>
    <style>body{font-family:Georgia,serif;padding:40px;max-width:800px;margin:0 auto;}
    h1{color:#0a1628;border-bottom:3px solid #c9a96e;padding-bottom:16px;}
    .score{font-size:48px;font-weight:bold;color:#c9a96e;}
    .item{padding:12px;margin:8px 0;border-radius:8px;border:1px solid #e2e8f0;}
    .correct{background:#f0fdf4;border-color:#86efac;}
    .wrong{background:#fef2f2;border-color:#fca5a5;}
    </style></head><body>
    <h1>✦ Aspire Visions — Exam Results</h1>
    <p><strong>Exam:</strong> ${document.querySelector('.exam-title').textContent}</p>
    <p><strong>Date:</strong> ${new Date().toLocaleDateString()}</p>
    <div class="score">${d.percentage}%</div>
    <p><strong>${d.passed ? '✅ PASSED' : '❌ FAILED'}</strong> — ${d.score}/${d.total} correct</p>
    <hr>
    ${d.details.map((q,i)=>`<div class="item ${q.correct?'correct':'wrong'}">
        <strong>${i+1}. ${q.question}</strong><br>
        Your Answer: ${q.your_answer?q.your_answer.toUpperCase()+'. '+q.your_text:'Not answered'}<br>
        ${!q.correct?`Correct Answer: ${q.correct_option.toUpperCase()}. ${q.correct_text}`:''}
    </div>`).join('')}
    </body></html>`);
    w.document.close();
    setTimeout(()=>w.print(), 500);
}

// Init timer display
const m = Math.floor(duration/60).toString().padStart(2,'0');
timerEl.textContent = m+':00';
</script>
</body>
</html>
<?php exit; }

// Normal exams page
include 'header.php';
$course_id = $student['course_id'];

$exams = $db->query("SELECT e.*, (SELECT COUNT(*) FROM exam_questions WHERE exam_id=e.id) as q_count, (SELECT id FROM exam_attempts WHERE student_id=$student_id AND exam_id=e.id ORDER BY started_at DESC LIMIT 1) as attempt_id, (SELECT percentage FROM exam_attempts WHERE student_id=$student_id AND exam_id=e.id ORDER BY started_at DESC LIMIT 1) as last_score FROM exams e WHERE e.course_id=$course_id AND e.is_published=1 ORDER BY e.created_at DESC")->fetch_all(MYSQLI_ASSOC);
?>

<div class="section-title">Exam Simulations</div>
<div class="section-sub">Practice with timed multiple-choice exams. Your results are sent to your trainer.</div>

<?php if (empty($exams)): ?>
<div class="card" style="text-align:center;padding:60px;">
    <div style="font-size:60px;margin-bottom:16px;">🎯</div>
    <h3 style="font-family:'Cormorant Garamond',serif;font-size:24px;color:var(--navy);margin-bottom:8px;">No Exams Available</h3>
    <p style="color:var(--text-muted);">Your trainer hasn't published any exams yet. Check back soon!</p>
</div>
<?php else: ?>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:20px;">
    <?php foreach ($exams as $e): ?>
    <div class="card">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:16px;">
            <div style="width:48px;height:48px;background:linear-gradient(135deg,rgba(201,169,110,0.2),rgba(201,169,110,0.05));border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:24px;">🎯</div>
            <?php if ($e['last_score'] !== null): ?>
            <span class="badge <?= $e['last_score'] >= $e['pass_percentage'] ? 'badge-success' : 'badge-danger' ?>">
                <?= $e['last_score'] >= $e['pass_percentage'] ? '✓ Passed' : '✗ Failed' ?> — <?= round($e['last_score']) ?>%
            </span>
            <?php else: ?>
            <span class="badge badge-gold">New</span>
            <?php endif; ?>
        </div>
        <h3 style="font-family:'Cormorant Garamond',serif;font-size:20px;color:var(--navy);margin-bottom:8px;"><?= htmlspecialchars($e['title']) ?></h3>
        <p style="font-size:13px;color:var(--text-muted);margin-bottom:16px;line-height:1.5;"><?= htmlspecialchars(substr($e['description'],0,80)) ?>...</p>
        <div style="display:flex;gap:16px;margin-bottom:20px;">
            <div style="font-size:12px;color:var(--text-muted);"><strong style="color:var(--navy)"><?= $e['q_count'] ?></strong> Questions</div>
            <div style="font-size:12px;color:var(--text-muted);"><strong style="color:var(--navy)"><?= $e['duration_minutes'] ?></strong> Minutes</div>
            <div style="font-size:12px;color:var(--text-muted);">Pass: <strong style="color:var(--navy)"><?= $e['pass_percentage'] ?>%</strong></div>
        </div>
        <a href="exams.php?take=<?= $e['id'] ?>" class="btn-gold" style="display:block;text-align:center;">
            <?= $e['attempt_id'] ? 'Retake Exam' : 'Start Exam' ?> →
        </a>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Past Attempts -->
<?php
$attempts = $db->query("SELECT a.*, e.title as exam_title FROM exam_attempts a JOIN exams e ON a.exam_id=e.id WHERE a.student_id=$student_id ORDER BY a.started_at DESC LIMIT 10")->fetch_all(MYSQLI_ASSOC);
if ($attempts): ?>
<div class="card" style="margin-top:28px;">
    <div class="card-header">
        <span class="card-title">📋 My Exam History</span>
    </div>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Exam</th><th>Score</th><th>Result</th><th>Date</th></tr></thead>
        <tbody>
        <?php foreach ($attempts as $a): ?>
        <tr>
            <td><?= htmlspecialchars($a['exam_title']) ?></td>
            <td><?= $a['score'] ?>/<?= $a['total_questions'] ?> (<?= round($a['percentage']) ?>%)</td>
            <td><span class="badge <?= $a['passed'] ? 'badge-success' : 'badge-danger' ?>"><?= $a['passed'] ? 'Passed' : 'Failed' ?></span></td>
            <td><?= date('M j, Y', strtotime($a['started_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php endif; ?>

<?php include 'footer.php'; ?>
