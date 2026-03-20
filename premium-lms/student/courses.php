<?php
require_once '../includes/config.php';

// ── All logic BEFORE any output ──────────────────────────────
requireStudent();
$db         = getDB();
$student_id = $_SESSION['student_id'];

// Load student record
$student = $db->query("SELECT s.*, c.name as course_name FROM students s LEFT JOIN courses c ON s.course_id=c.id WHERE s.id=$student_id")->fetch_assoc();
$course_id = $student['course_id'];

// Handle quiz submission (must be before any output)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_quiz'])) {
    $sub_id    = (int)$_POST['subchapter_id'];
    $questions = $db->query("SELECT * FROM quizzes WHERE subchapter_id=$sub_id")->fetch_all(MYSQLI_ASSOC);
    $score = 0; $total = count($questions);
    foreach ($questions as $q) {
        if (strtolower($_POST['q_'.$q['id']] ?? '') === strtolower($q['correct_option'])) $score++;
    }
    $pct    = $total > 0 ? round($score / $total * 100) : 0;
    $passed = $pct >= 60 ? 1 : 0;

    $existing = $db->query("SELECT id FROM student_progress WHERE student_id=$student_id AND subchapter_id=$sub_id")->fetch_assoc();
    if ($existing) {
        $db->query("UPDATE student_progress SET is_completed=1, quiz_passed=$passed, quiz_score=$score, completed_at=NOW() WHERE student_id=$student_id AND subchapter_id=$sub_id");
    } else {
        $db->query("INSERT INTO student_progress (student_id, subchapter_id, is_completed, quiz_passed, quiz_score, completed_at) VALUES ($student_id, $sub_id, 1, $passed, $score, NOW())");
    }
    header("Location: courses.php?sub=$sub_id&qr=1&score=$score&total=$total&passed=$passed");
    exit;
}

// Load chapters + subchapters
$chapters = $db->query("SELECT * FROM chapters WHERE course_id=$course_id AND is_published=1 ORDER BY order_num,id")->fetch_all(MYSQLI_ASSOC);
foreach ($chapters as &$ch) {
    $ch['subchapters'] = $db->query("SELECT sc.*, sp.is_completed, sp.quiz_passed, sp.quiz_score
        FROM subchapters sc
        LEFT JOIN student_progress sp ON sc.id=sp.subchapter_id AND sp.student_id=$student_id
        WHERE sc.chapter_id={$ch['id']} AND sc.is_published=1
        ORDER BY sc.order_num, sc.id")->fetch_all(MYSQLI_ASSOC);
}
unset($ch);

// Compute sequential unlock
$prev_done = true;
foreach ($chapters as &$ch) {
    foreach ($ch['subchapters'] as &$sub) {
        $sub['unlocked'] = $prev_done;
        $prev_done = ($sub['is_completed'] && $sub['quiz_passed']);
    }
}
unset($ch, $sub);

// Load subchapter view if requested
$view_sub = null;
if (isset($_GET['sub'])) {
    $sub_id   = (int)$_GET['sub'];
    $view_sub = $db->query("SELECT sc.*, ch.title as ch_title, ch.course_id
        FROM subchapters sc
        JOIN chapters ch ON sc.chapter_id=ch.id
        WHERE sc.id=$sub_id AND ch.course_id=$course_id AND sc.is_published=1")->fetch_assoc();
    if ($view_sub) {
        $view_sub['quiz']     = $db->query("SELECT * FROM quizzes WHERE subchapter_id=$sub_id")->fetch_all(MYSQLI_ASSOC);
        $view_sub['progress'] = $db->query("SELECT * FROM student_progress WHERE student_id=$student_id AND subchapter_id=$sub_id")->fetch_assoc();
    }
}

// ── Now output begins ─────────────────────────────────────────
include 'header.php';
?>
<style>
/* ── Sidebar ── */
.course-layout { display:grid; grid-template-columns:300px 1fr; gap:24px; }
.course-sidebar { position:sticky; top:90px; max-height:calc(100vh - 110px); overflow-y:auto; }
.sidebar-chapter { margin-bottom:8px; }
.sidebar-ch-title { font-size:11px; font-weight:700; letter-spacing:1.5px; text-transform:uppercase; color:var(--text-muted); padding:10px 16px 6px; }
.sidebar-lesson { display:flex; align-items:center; gap:10px; padding:10px 16px; border-radius:8px; cursor:pointer; transition:all 0.2s; text-decoration:none; }
.sidebar-lesson:hover { background:rgba(201,169,110,0.06); }
.sidebar-lesson.active { background:rgba(201,169,110,0.12); border-left:3px solid var(--gold); }
.sidebar-lesson.locked { opacity:0.45; cursor:not-allowed; pointer-events:none; }
.lesson-icon { width:28px; height:28px; border-radius:6px; display:flex; align-items:center; justify-content:center; font-size:13px; flex-shrink:0; }
.lesson-icon.done  { background:rgba(16,185,129,0.15); }
.lesson-icon.open  { background:rgba(201,169,110,0.12); }
.lesson-icon.lock  { background:rgba(148,163,184,0.1); }
.lesson-label { font-size:12px; font-weight:500; color:var(--text); line-height:1.3; }

/* ── Lesson content viewer ── */
.lesson-content { background:#fff; border-radius:16px; padding:40px 48px; box-shadow:0 2px 8px rgba(0,0,0,0.06); line-height:1.85; color:#374151; font-size:15px; }
.lesson-content h1 { font-family:'Cormorant Garamond',serif; font-size:38px; color:#0a1628; margin:32px 0 14px; font-weight:600; }
.lesson-content h2 { font-family:'Cormorant Garamond',serif; font-size:28px; color:#0a1628; margin:28px 0 12px; }
.lesson-content h3 { font-family:'Cormorant Garamond',serif; font-size:22px; color:#0a1628; margin:22px 0 10px; }
.lesson-content p  { margin-bottom:16px; }
.lesson-content strong, .lesson-content b { color:#0a1628; }
.lesson-content blockquote { border-left:4px solid #c9a96e; padding:12px 18px; background:rgba(201,169,110,0.05); border-radius:0 8px 8px 0; margin:20px 0; font-style:italic; color:#64748b; }
.lesson-content code { background:#f1f5f9; padding:2px 7px; border-radius:4px; font-family:monospace; font-size:13px; color:#0a1628; }
.lesson-content pre { background:#0a1628; color:#e2e8f0; padding:20px 24px; border-radius:10px; overflow-x:auto; font-size:13px; margin:20px 0; }
.lesson-content ul, .lesson-content ol { padding-left:24px; margin:14px 0; }
.lesson-content li { margin-bottom:6px; }
.lesson-content a { color:#c9a96e; }
.lesson-content hr { border:none; border-top:1px solid #f1f5f9; margin:28px 0; }
/* Video blocks inside lesson */
.lesson-content .lesson-video-block { margin:28px -8px; border-radius:12px; overflow:hidden; background:#0a1628; box-shadow:0 8px 30px rgba(0,0,0,0.15); }
.lesson-content .lesson-video-block video { width:100%; max-height:480px; display:block; background:#000; }
.lesson-content .lesson-video-block iframe { width:100%; height:440px; border:none; display:block; }
.lesson-content .lesson-video-caption { padding:10px 18px; background:rgba(201,169,110,0.08); font-size:12px; color:#c9a96e; font-style:italic; }
/* Video blocks inserted by trainer rich editor */
.lesson-content .video-block { margin:28px 0; border-radius:12px; overflow:hidden; background:#0a1628; box-shadow:0 8px 30px rgba(0,0,0,0.15); }
.lesson-content .video-block video { width:100%; max-height:500px; display:block; background:#000; }
.lesson-content .video-block .video-block-label { background:linear-gradient(135deg,#0a1628,#1a3a5c); color:#c9a96e; font-size:11px; font-weight:700; letter-spacing:2px; text-transform:uppercase; padding:10px 16px; }
.lesson-content .video-remove-btn { display:none !important; } /* Hide remove buttons in student view */

/* ── Quiz ── */
.quiz-card { background:#f8fafc; border-radius:14px; padding:28px; border:1px solid #f1f5f9; margin-top:32px; }
.quiz-option { display:flex; align-items:center; gap:12px; padding:12px 16px; border:2px solid #f1f5f9; border-radius:10px; cursor:pointer; margin-bottom:8px; transition:all 0.2s; }
.quiz-option:hover { border-color:#c9a96e; background:rgba(201,169,110,0.04); }
.quiz-option input { accent-color:#c9a96e; width:16px; height:16px; }

@media(max-width:900px){
    .course-layout{grid-template-columns:1fr !important;}
    .course-sidebar{position:static !important;max-height:none !important;margin-bottom:16px;}
    .lesson-content{padding:24px 20px !important;}
}
@media(max-width:600px){
    .lesson-content{padding:18px 14px !important;}
    .lesson-content h1{font-size:26px !important;}
    .lesson-content h2{font-size:22px !important;}
    .lesson-content h3{font-size:18px !important;}
    .video-block{margin:16px 0 !important;border-radius:8px !important;}
    .quiz-card{padding:20px 16px !important;}
    .quiz-option{padding:10px 14px !important;}
}
</style>

<?php if ($view_sub): ?>
<!-- ════ LESSON VIEWER ════ -->
<div class="course-layout">

    <!-- Sidebar -->
    <div class="course-sidebar">
        <div class="card" style="padding:16px;">
            <div style="font-size:11px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:var(--text-muted);padding:0 4px 10px;border-bottom:1px solid #f1f5f9;margin-bottom:10px;">Course Contents</div>
            <?php foreach ($chapters as $ch): ?>
            <div class="sidebar-chapter">
                <div class="sidebar-ch-title"><?= htmlspecialchars($ch['title']) ?></div>
                <?php foreach ($ch['subchapters'] as $sub): ?>
                <?php
                $done    = $sub['is_completed'] && $sub['quiz_passed'];
                $active  = $sub['id'] == $view_sub['id'];
                $unlocked= $sub['unlocked'] || $done;
                $cls     = $active?'active':($unlocked?'':' locked');
                $icon    = $done?'✅':($unlocked?'▶':'🔒');
                $icls    = $done?'done':($unlocked?'open':'lock');
                ?>
                <?php if ($unlocked): ?>
                <a href="courses.php?sub=<?= $sub['id'] ?>" class="sidebar-lesson <?= $cls ?>">
                    <div class="lesson-icon <?= $icls ?>"><?= $icon ?></div>
                    <div class="lesson-label"><?= htmlspecialchars($sub['title']) ?></div>
                </a>
                <?php else: ?>
                <div class="sidebar-lesson locked">
                    <div class="lesson-icon lock">🔒</div>
                    <div class="lesson-label" style="color:var(--text-muted);"><?= htmlspecialchars($sub['title']) ?></div>
                </div>
                <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Main Lesson Area -->
    <div>
        <!-- Breadcrumb -->
        <div style="font-size:12px;color:var(--text-muted);margin-bottom:16px;">
            <a href="courses.php" style="color:var(--gold);text-decoration:none;">My Course</a> /
            <?= htmlspecialchars($view_sub['ch_title']) ?> /
            <strong style="color:var(--navy);"><?= htmlspecialchars($view_sub['title']) ?></strong>
        </div>

        <!-- Lesson Header -->
        <div style="background:linear-gradient(135deg,var(--navy),#1a3a5c);border-radius:16px;padding:28px 36px;margin-bottom:20px;position:relative;overflow:hidden;">
            <div style="position:absolute;right:-30px;top:-30px;width:150px;height:150px;background:radial-gradient(circle,rgba(201,169,110,0.2),transparent);border-radius:50%;"></div>
            <div style="position:relative;z-index:1;">
                <p style="color:var(--gold);font-size:11px;letter-spacing:2px;text-transform:uppercase;margin-bottom:6px;"><?= htmlspecialchars($view_sub['ch_title']) ?></p>
                <h1 style="font-family:'Cormorant Garamond',serif;font-size:28px;color:#fff;margin-bottom:10px;"><?= htmlspecialchars($view_sub['title']) ?></h1>
                <div style="display:flex;gap:20px;font-size:12px;color:rgba(255,255,255,0.5);">
                    <span><?= max(1,ceil(str_word_count(strip_tags($view_sub['content']??''))/200)) ?> min read</span>
                    <?php if (!empty($view_sub['quiz'])): ?>
                    <span>· <?= count($view_sub['quiz']) ?> quiz questions</span>
                    <?php endif; ?>
                    <?php if ($view_sub['progress'] && $view_sub['progress']['is_completed']): ?>
                    <span style="color:#6ee7b7;">· ✅ Completed</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Rich Content -->
        <div class="lesson-content">
            <?php
            $lesson_html = $view_sub['content'] ?? '';
            // Remove trainer-only buttons (remove video buttons) from student view
            $lesson_html = preg_replace('/<button[^>]*class="video-remove-btn"[^>]*>.*?<\/button>/si', '', $lesson_html);
            // Make all video blocks non-editable in student view
            $lesson_html = str_replace(' contenteditable="false"', '', $lesson_html);
            $lesson_html = str_replace(' contenteditable="true"', '', $lesson_html);
            ?>
            <?php if (empty(trim(strip_tags($lesson_html)))):?>
            <p style="color:var(--text-muted);font-style:italic;">This lesson has no content yet. Check back soon.</p>
            <?php else: ?>
            <?= $lesson_html ?>
            <?php endif; ?>
        </div>

        <!-- Quiz Section -->
        <?php if (!empty($view_sub['quiz'])): ?>
        <div class="quiz-card">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;">
                <h3 style="font-family:'Cormorant Garamond',serif;font-size:24px;color:var(--navy);">✏️ Lesson Quiz</h3>
                <?php if ($view_sub['progress'] && $view_sub['progress']['quiz_passed']): ?>
                <span class="badge badge-success" style="font-size:12px;padding:6px 14px;">✅ Passed — <?= $view_sub['progress']['quiz_score'] ?>/<?= count($view_sub['quiz']) ?></span>
                <?php endif; ?>
            </div>

            <?php if (isset($_GET['qr'])): ?>
            <?php $passed=$_GET['passed']; $score=$_GET['score']; $total=$_GET['total']; $pct = $total>0?round($score/$total*100):0; ?>
            <div class="alert <?= $passed?'alert-success':'alert-error' ?>" style="font-size:15px;margin-bottom:20px;padding:18px;">
                <?php if ($passed): ?>
                🎉 <strong>Passed!</strong> You scored <?= $score ?>/<?= $total ?> (<?= $pct ?>%) — Excellent work! The next lesson is now unlocked.
                <?php else: ?>
                ❌ <strong>Not quite.</strong> You scored <?= $score ?>/<?= $total ?> (<?= $pct ?>%). You need 60% to proceed. Review the lesson and try again!
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if (!($view_sub['progress'] && $view_sub['progress']['quiz_passed'])): ?>
            <form method="POST">
                <input type="hidden" name="subchapter_id" value="<?= $view_sub['id'] ?>">
                <?php foreach ($view_sub['quiz'] as $qi => $q): ?>
                <div style="background:#fff;border-radius:12px;padding:20px;margin-bottom:16px;border:1px solid #f1f5f9;">
                    <div style="font-size:14px;font-weight:600;color:var(--navy);margin-bottom:14px;"><?= ($qi+1) ?>. <?= htmlspecialchars($q['question']) ?></div>
                    <?php foreach (['a','b','c','d'] as $opt): ?>
                    <?php if ($q['option_'.$opt]): ?>
                    <label class="quiz-option">
                        <input type="radio" name="q_<?= $q['id'] ?>" value="<?= $opt ?>" required>
                        <span style="font-size:13px;"><strong style="color:var(--navy);"><?= strtoupper($opt) ?>.</strong> <?= htmlspecialchars($q['option_'.$opt]) ?></span>
                    </label>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>
                <button type="submit" name="submit_quiz" class="btn-gold" style="margin-top:8px;">Submit Quiz ✦</button>
            </form>
            <?php else: ?>
            <div class="alert alert-success">You've already passed this quiz! ✅ Continue to the next lesson from the sidebar.</div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Navigation -->
        <?php
        // Find prev/next
        $all_subs = [];
        foreach ($chapters as $ch) foreach ($ch['subchapters'] as $s) $all_subs[] = $s;
        $cur_idx = array_search($view_sub['id'], array_column($all_subs, 'id'));
        $prev = ($cur_idx > 0) ? $all_subs[$cur_idx-1] : null;
        $next = ($cur_idx !== false && $cur_idx < count($all_subs)-1) ? $all_subs[$cur_idx+1] : null;
        ?>
        <div style="display:flex;justify-content:space-between;margin-top:24px;">
            <div>
                <?php if ($prev && ($prev['is_completed'] || $prev['unlocked'])): ?>
                <a href="courses.php?sub=<?= $prev['id'] ?>" class="btn-outline" style="font-size:12px;">← <?= htmlspecialchars($prev['title']) ?></a>
                <?php endif; ?>
            </div>
            <div>
                <?php if ($next && $next['unlocked']): ?>
                <a href="courses.php?sub=<?= $next['id'] ?>" class="btn-gold" style="font-size:12px;"><?= htmlspecialchars($next['title']) ?> →</a>
                <?php elseif ($next): ?>
                <span style="font-size:12px;color:var(--text-muted);padding:10px 16px;">🔒 Complete this quiz to unlock next lesson</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php else: ?>
<!-- ════ COURSE OVERVIEW ════ -->
<div class="section-title">My Course</div>
<div class="section-sub">Complete each lesson sequentially — pass the quiz to unlock the next</div>

<?php if (empty($chapters)): ?>
<div class="card" style="text-align:center;padding:60px;">
    <div style="font-size:60px;margin-bottom:16px;">📚</div>
    <h3 style="font-family:'Cormorant Garamond',serif;font-size:24px;color:var(--navy);margin-bottom:8px;">Content Coming Soon</h3>
    <p style="color:var(--text-muted);">Your trainer is preparing the course content. Check back soon!</p>
</div>
<?php else: ?>
<?php foreach ($chapters as $i => $ch): ?>
<?php $ch_done=array_sum(array_column($ch['subchapters'],'is_completed')); $ch_total=count($ch['subchapters']); $ch_pct=$ch_total>0?round($ch_done/$ch_total*100):0; ?>
<div class="card" style="margin-bottom:20px;">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
        <div>
            <h3 style="font-family:'Cormorant Garamond',serif;font-size:22px;color:var(--navy);">Chapter <?= $i+1 ?>: <?= htmlspecialchars($ch['title']) ?></h3>
            <?php if ($ch['description']): ?><p style="font-size:12px;color:var(--text-muted);"><?= htmlspecialchars($ch['description']) ?></p><?php endif; ?>
        </div>
        <div style="text-align:right;">
            <div style="font-family:'Cormorant Garamond',serif;font-size:32px;font-weight:700;color:var(--gold);"><?= $ch_pct ?>%</div>
            <div style="font-size:11px;color:var(--text-muted);"><?= $ch_done ?>/<?= $ch_total ?> lessons</div>
        </div>
    </div>
    <div class="progress-wrap" style="margin-bottom:18px;"><div class="progress-fill" style="width:<?= $ch_pct ?>%"></div></div>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:12px;">
        <?php foreach ($ch['subchapters'] as $sub): ?>
        <?php $done=$sub['is_completed']&&$sub['quiz_passed']; ?>
        <div style="border:1px solid <?= $done?'rgba(16,185,129,0.2)':($sub['unlocked']?'rgba(201,169,110,0.25)':'#f1f5f9') ?>;border-radius:12px;padding:16px;background:<?= $done?'rgba(16,185,129,0.03)':($sub['unlocked']?'#fff':'#fafbfc') ?>;">
            <div style="display:flex;gap:12px;align-items:flex-start;">
                <div style="width:36px;height:36px;border-radius:8px;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:18px;background:<?= $done?'rgba(16,185,129,0.1)':($sub['unlocked']?'rgba(201,169,110,0.1)':'rgba(148,163,184,0.08)') ?>;">
                    <?= $done?'✅':($sub['unlocked']?'▶':'🔒') ?>
                </div>
                <div style="flex:1;">
                    <div style="font-size:13px;font-weight:600;color:<?= $sub['unlocked']||$done?'var(--navy)':'var(--text-muted)' ?>;margin-bottom:4px;"><?= htmlspecialchars($sub['title']) ?></div>
                    <div style="font-size:10px;color:var(--text-muted);"><?= max(1,ceil(str_word_count(strip_tags($sub['content']??''))/200)) ?> min</div>
                </div>
            </div>
            <?php if ($sub['unlocked'] || $done): ?>
            <a href="courses.php?sub=<?= $sub['id'] ?>" class="btn-gold" style="display:block;text-align:center;margin-top:12px;font-size:11px;padding:8px;"><?= $done?'📖 Review':'▶ Start' ?></a>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>
<?php endif; ?>

<?php include 'footer.php'; ?>
