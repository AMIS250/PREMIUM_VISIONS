<?php
require_once '../includes/config.php';
include 'header.php';

$trainer_id = $_SESSION['trainer_id'];
$course_id  = $trainer['course_id'];
$success = ''; $error = '';

// ── Handle all POST actions ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_chapter') {
        $title = sanitize($_POST['title'] ?? '');
        $desc  = sanitize($_POST['description'] ?? '');
        $order = (int)($_POST['order_num'] ?? 0);
        if ($title) {
            $stmt = $db->prepare("INSERT INTO chapters (course_id,title,description,order_num,created_by) VALUES (?,?,?,?,?)");
            $stmt->bind_param('issii', $course_id, $title, $desc, $order, $trainer_id);
            $stmt->execute();
            $success = 'Chapter added!';
        }

    } elseif ($action === 'edit_chapter') {
        $cid   = (int)$_POST['chapter_id'];
        $title = sanitize($_POST['title'] ?? '');
        $desc  = sanitize($_POST['description'] ?? '');
        $order = (int)($_POST['order_num'] ?? 0);
        $stmt  = $db->prepare("UPDATE chapters SET title=?,description=?,order_num=? WHERE id=? AND created_by=?");
        $stmt->bind_param('ssiii', $title, $desc, $order, $cid, $trainer_id);
        $stmt->execute();
        $success = 'Chapter updated!';

    } elseif ($action === 'delete_chapter') {
        $cid = (int)$_POST['chapter_id'];
        $db->query("DELETE FROM chapters WHERE id=$cid AND created_by=$trainer_id");
        $success = 'Chapter deleted.';

    } elseif ($action === 'publish_chapter') {
        $cid = (int)$_POST['chapter_id'];
        $pub = (int)$_POST['published'];
        $db->query("UPDATE chapters SET is_published=$pub WHERE id=$cid AND created_by=$trainer_id");
        $success = $pub ? 'Chapter published!' : 'Chapter unpublished.';

    } elseif ($action === 'add_subchapter') {
        $chid    = (int)$_POST['chapter_id'];
        $title   = sanitize($_POST['title'] ?? '');
        $content = $_POST['content'] ?? ''; // Rich HTML — not sanitized so formatting is preserved
        $order   = (int)($_POST['order_num'] ?? 0);
        if ($title) {
            $stmt = $db->prepare("INSERT INTO subchapters (chapter_id,title,content,order_num,is_published) VALUES (?,?,?,?,0)");
            $stmt->bind_param('issi', $chid, $title, $content, $order);
            $stmt->execute();
            $sub_id = $db->insert_id;
            // Add quizzes
            foreach (($_POST['quiz_question'] ?? []) as $qi => $q) {
                if (!trim($q)) continue;
                $qa   = sanitize($_POST['quiz_a'][$qi] ?? '');
                $qb   = sanitize($_POST['quiz_b'][$qi] ?? '');
                $qc   = sanitize($_POST['quiz_c'][$qi] ?? '');
                $qd   = sanitize($_POST['quiz_d'][$qi] ?? '');
                $corr = sanitize($_POST['quiz_correct'][$qi] ?? 'a');
                $stmt2 = $db->prepare("INSERT INTO quizzes (subchapter_id,question,option_a,option_b,option_c,option_d,correct_option) VALUES (?,?,?,?,?,?,?)");
                $stmt2->bind_param('issssss', $sub_id, $q, $qa, $qb, $qc, $qd, $corr);
                $stmt2->execute();
            }
            $success = 'Lesson created successfully!';
        }

    } elseif ($action === 'edit_subchapter') {
        $sid     = (int)$_POST['sub_id'];
        $title   = sanitize($_POST['title'] ?? '');
        $content = $_POST['content'] ?? '';
        $order   = (int)($_POST['order_num'] ?? 0);
        $stmt    = $db->prepare("UPDATE subchapters sc JOIN chapters ch ON sc.chapter_id=ch.id SET sc.title=?,sc.content=?,sc.order_num=? WHERE sc.id=? AND ch.created_by=?");
        $stmt->bind_param('ssiii', $title, $content, $order, $sid, $trainer_id);
        $stmt->execute();

        // Delete old quizzes and re-insert
        $db->query("DELETE FROM quizzes WHERE subchapter_id=$sid");
        foreach (($_POST['quiz_question'] ?? []) as $qi => $q) {
            if (!trim($q)) continue;
            $qa   = sanitize($_POST['quiz_a'][$qi] ?? '');
            $qb   = sanitize($_POST['quiz_b'][$qi] ?? '');
            $qc   = sanitize($_POST['quiz_c'][$qi] ?? '');
            $qd   = sanitize($_POST['quiz_d'][$qi] ?? '');
            $corr = sanitize($_POST['quiz_correct'][$qi] ?? 'a');
            $stmt2 = $db->prepare("INSERT INTO quizzes (subchapter_id,question,option_a,option_b,option_c,option_d,correct_option) VALUES (?,?,?,?,?,?,?)");
            $stmt2->bind_param('issssss', $sid, $q, $qa, $qb, $qc, $qd, $corr);
            $stmt2->execute();
        }
        $success = 'Lesson updated!';

    } elseif ($action === 'publish_sub') {
        $sid = (int)$_POST['sub_id'];
        $pub = (int)$_POST['published'];
        $db->query("UPDATE subchapters sc JOIN chapters ch ON sc.chapter_id=ch.id SET sc.is_published=$pub WHERE sc.id=$sid AND ch.created_by=$trainer_id");
        $success = $pub ? 'Lesson published!' : 'Lesson unpublished.';

    } elseif ($action === 'delete_sub') {
        $sid = (int)$_POST['sub_id'];
        $db->query("DELETE sc FROM subchapters sc JOIN chapters ch ON sc.chapter_id=ch.id WHERE sc.id=$sid AND ch.created_by=$trainer_id");
        $success = 'Lesson deleted.';
    }
}

// Load chapters with subchapters
$chapters = $db->query("SELECT * FROM chapters WHERE course_id=$course_id ORDER BY order_num,id")->fetch_all(MYSQLI_ASSOC);
foreach ($chapters as &$ch) {
    $ch['subchapters'] = $db->query("SELECT sc.*,(SELECT COUNT(*) FROM quizzes WHERE subchapter_id=sc.id) as quiz_count FROM subchapters sc WHERE sc.chapter_id={$ch['id']} ORDER BY sc.order_num,sc.id")->fetch_all(MYSQLI_ASSOC);
}
unset($ch);

// Edit sub data if requested
$edit_sub = null;
$edit_sub_quizzes = [];
if (isset($_GET['edit_sub'])) {
    $sid = (int)$_GET['edit_sub'];
    $edit_sub = $db->query("SELECT * FROM subchapters WHERE id=$sid")->fetch_assoc();
    $edit_sub_quizzes = $db->query("SELECT * FROM quizzes WHERE subchapter_id=$sid ORDER BY id")->fetch_all(MYSQLI_ASSOC);
}
$edit_chapter = null;
if (isset($_GET['edit_ch'])) {
    $cid = (int)$_GET['edit_ch'];
    $edit_chapter = $db->query("SELECT * FROM chapters WHERE id=$cid AND created_by=$trainer_id")->fetch_assoc();
}
?>

<style>
/* ── Rich Text Editor Styles ─────────────────────────────── */
.editor-wrap {
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    overflow: hidden;
    background: #fff;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
}

.editor-toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    padding: 10px 12px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    align-items: center;
}

.tb-btn {
    width: 34px;
    height: 34px;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    background: #fff;
    cursor: pointer;
    font-size: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.15s;
    color: var(--text);
    font-family: inherit;
    font-weight: 600;
}
.tb-btn:hover { background: rgba(201,169,110,0.12); border-color: var(--gold); color: var(--navy); }
.tb-btn.active { background: var(--navy); color: #fff; border-color: var(--navy); }
.tb-sep { width: 1px; height: 24px; background: #e2e8f0; margin: 0 4px; }

.tb-select {
    height: 34px;
    padding: 0 8px;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    background: #fff;
    font-size: 13px;
    cursor: pointer;
    color: var(--text);
    outline: none;
}
.tb-select:hover { border-color: var(--gold); }

.tb-video-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 34px;
    padding: 0 14px;
    background: linear-gradient(135deg, var(--gold), var(--gold-light));
    color: var(--navy);
    border: none;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    letter-spacing: 0.5px;
    transition: all 0.2s;
    font-family: 'Montserrat', sans-serif;
}
.tb-video-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(201,169,110,0.4); }

.editor-body {
    min-height: 320px;
    max-height: 600px;
    overflow-y: auto;
    padding: 24px 28px;
    outline: none;
    font-size: 15px;
    line-height: 1.8;
    color: #1e293b;
    font-family: 'Montserrat', sans-serif;
}
.editor-body:empty::before {
    content: attr(data-placeholder);
    color: #94a3b8;
    pointer-events: none;
}

/* Content formatting styles (same in editor and student view) */
.editor-body h1, .lesson-content h1 { font-family: 'Cormorant Garamond', serif; font-size: 32px; color: #0a1628; margin: 24px 0 12px; font-weight: 700; border-bottom: 2px solid #c9a96e; padding-bottom: 8px; }
.editor-body h2, .lesson-content h2 { font-family: 'Cormorant Garamond', serif; font-size: 26px; color: #0a1628; margin: 20px 0 10px; font-weight: 600; }
.editor-body h3, .lesson-content h3 { font-family: 'Cormorant Garamond', serif; font-size: 20px; color: #0a1628; margin: 16px 0 8px; font-weight: 600; }
.editor-body p, .lesson-content p { margin: 0 0 14px; }
.editor-body ul, .lesson-content ul { padding-left: 24px; margin: 0 0 14px; }
.editor-body ol, .lesson-content ol { padding-left: 24px; margin: 0 0 14px; }
.editor-body li, .lesson-content li { margin-bottom: 6px; }
.editor-body blockquote, .lesson-content blockquote {
    border-left: 4px solid #c9a96e;
    margin: 16px 0;
    padding: 12px 20px;
    background: rgba(201,169,110,0.06);
    border-radius: 0 8px 8px 0;
    color: #475569;
    font-style: italic;
}

/* Embedded video block in editor & student view */
.video-block {
    margin: 20px 0;
    border-radius: 12px;
    overflow: hidden;
    background: #000;
    position: relative;
}
.video-block video {
    width: 100%;
    display: block;
    max-height: 480px;
    background: #000;
}
.video-block-label {
    background: linear-gradient(135deg, #0a1628, #1a3a5c);
    color: #c9a96e;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 2px;
    text-transform: uppercase;
    padding: 6px 14px;
    display: flex;
    align-items: center;
    gap: 6px;
}
.video-remove-btn {
    margin-left: auto;
    background: rgba(239,68,68,0.2);
    color: #fca5a5;
    border: none;
    border-radius: 4px;
    padding: 2px 8px;
    font-size: 11px;
    cursor: pointer;
}
.video-remove-btn:hover { background: #dc2626; color: #fff; }

/* Upload progress overlay */
.upload-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(10,22,40,0.7);
    z-index: 9999;
    align-items: center;
    justify-content: center;
    backdrop-filter: blur(4px);
}
.upload-overlay.show { display: flex; }
.upload-box {
    background: #fff;
    border-radius: 16px;
    padding: 40px 48px;
    text-align: center;
    min-width: 320px;
}
.upload-progress-bar {
    height: 6px;
    background: #f1f5f9;
    border-radius: 50px;
    overflow: hidden;
    margin: 16px 0 8px;
}
.upload-progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #c9a96e, #e8c87a);
    border-radius: 50px;
    transition: width 0.3s;
    width: 0%;
}
</style>

<div class="section-title">Course Content</div>
<div class="section-sub">Build your course with chapters, lessons, and rich content — including videos</div>

<?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<!-- Upload overlay -->
<div class="upload-overlay" id="upload-overlay">
    <div class="upload-box">
        <div style="font-size:40px;margin-bottom:12px;">🎬</div>
        <div style="font-family:'Cormorant Garamond',serif;font-size:22px;color:#0a1628;margin-bottom:4px;">Uploading Video</div>
        <div style="font-size:13px;color:#64748b;margin-bottom:4px;" id="upload-filename">Please wait...</div>
        <div class="upload-progress-bar"><div class="upload-progress-fill" id="upload-progress"></div></div>
        <div style="font-size:12px;color:#94a3b8;" id="upload-percent">0%</div>
    </div>
</div>

<!-- Hidden file input for video -->
<input type="file" id="video-file-input" accept="video/mp4,video/webm,video/ogg,video/quicktime,.mp4,.webm,.ogg,.mov,.avi" style="display:none">

<!-- ── ADD CHAPTER ─────────────────────────────────────────── -->
<div class="card" style="margin-bottom:24px;">
    <div class="card-header">
        <span class="card-title">➕ <?= $edit_chapter ? 'Edit Chapter' : 'Add New Chapter' ?></span>
        <?php if ($edit_chapter): ?>
        <a href="content.php" class="btn-outline" style="font-size:11px;padding:6px 14px;">✕ Cancel Edit</a>
        <?php endif; ?>
    </div>
    <form method="POST">
        <input type="hidden" name="action" value="<?= $edit_chapter ? 'edit_chapter' : 'add_chapter' ?>">
        <?php if ($edit_chapter): ?>
        <input type="hidden" name="chapter_id" value="<?= $edit_chapter['id'] ?>">
        <?php endif; ?>
        <div style="display:grid;grid-template-columns:2fr 1fr auto;gap:16px;align-items:end;">
            <div class="form-group" style="margin:0">
                <label>Chapter Title</label>
                <input type="text" name="title" required placeholder="e.g. Introduction to the Course"
                       value="<?= htmlspecialchars($edit_chapter['title'] ?? '') ?>">
            </div>
            <div class="form-group" style="margin:0">
                <label>Order #</label>
                <input type="number" name="order_num" min="0"
                       value="<?= $edit_chapter['order_num'] ?? count($chapters)+1 ?>">
            </div>
            <button type="submit" class="btn-gold" style="height:44px;">
                <?= $edit_chapter ? 'Save Changes' : 'Add Chapter' ?>
            </button>
        </div>
        <div class="form-group" style="margin-top:14px;">
            <label>Description (optional)</label>
            <input type="text" name="description" placeholder="Brief chapter overview..."
                   value="<?= htmlspecialchars($edit_chapter['description'] ?? '') ?>">
        </div>
    </form>
</div>

<!-- ── CHAPTERS + SUBCHAPTERS ─────────────────────────────── -->
<?php if (empty($chapters)): ?>
<div class="card" style="text-align:center;padding:60px;">
    <div style="font-size:60px;margin-bottom:16px;">📚</div>
    <p style="color:var(--text-muted);">No chapters yet. Add your first chapter above!</p>
</div>
<?php endif; ?>

<?php foreach ($chapters as $ci => $ch): ?>
<div class="card" style="margin-bottom:20px;">
    <!-- Chapter Header -->
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;padding-bottom:16px;border-bottom:1px solid #f1f5f9;">
        <div>
            <h3 style="font-family:'Cormorant Garamond',serif;font-size:22px;color:var(--navy);">
                Chapter <?= $ci+1 ?>: <?= htmlspecialchars($ch['title']) ?>
            </h3>
            <?php if ($ch['description']): ?>
            <p style="font-size:12px;color:var(--text-muted);margin-top:2px;"><?= htmlspecialchars($ch['description']) ?></p>
            <?php endif; ?>
        </div>
        <div style="display:flex;gap:8px;align-items:center;flex-shrink:0;">
            <span class="badge <?= $ch['is_published']?'badge-success':'badge-danger' ?>"><?= $ch['is_published']?'Published':'Draft' ?></span>
            <a href="?edit_ch=<?= $ch['id'] ?>" class="btn-outline" style="font-size:11px;padding:6px 12px;">✏️ Edit</a>
            <form method="POST" style="display:inline;">
                <input type="hidden" name="action" value="publish_chapter">
                <input type="hidden" name="chapter_id" value="<?= $ch['id'] ?>">
                <input type="hidden" name="published" value="<?= $ch['is_published']?0:1 ?>">
                <button type="submit" class="btn-gold" style="font-size:11px;padding:6px 12px;"><?= $ch['is_published']?'Unpublish':'Publish' ?></button>
            </form>
            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete chapter and all its lessons?')">
                <input type="hidden" name="action" value="delete_chapter">
                <input type="hidden" name="chapter_id" value="<?= $ch['id'] ?>">
                <button type="submit" class="btn-danger" style="padding:6px 10px;">🗑</button>
            </form>
        </div>
    </div>

    <!-- Subchapters list -->
    <?php foreach ($ch['subchapters'] as $sub): ?>
    <div style="display:flex;align-items:center;gap:12px;padding:12px;background:#fafbfc;border:1px solid #f1f5f9;border-radius:10px;margin-bottom:8px;">
        <div style="width:36px;height:36px;background:rgba(201,169,110,0.1);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0;">📄</div>
        <div style="flex:1;min-width:0;">
            <div style="font-size:13px;font-weight:600;color:var(--navy);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($sub['title']) ?></div>
            <div style="font-size:11px;color:var(--text-muted);"><?= $sub['quiz_count'] ?> quiz question<?= $sub['quiz_count']!=1?'s':'' ?> · <?= $sub['is_published']?'<span style="color:#059669">Published</span>':'<span style="color:#dc2626">Draft</span>' ?></div>
        </div>
        <div style="display:flex;gap:6px;flex-shrink:0;">
            <a href="?edit_sub=<?= $sub['id'] ?>" class="btn-gold" style="font-size:10px;padding:5px 12px;">✏️ Edit</a>
            <form method="POST" style="display:inline;">
                <input type="hidden" name="action" value="publish_sub">
                <input type="hidden" name="sub_id" value="<?= $sub['id'] ?>">
                <input type="hidden" name="published" value="<?= $sub['is_published']?0:1 ?>">
                <button type="submit" class="btn-outline" style="font-size:10px;padding:5px 10px;"><?= $sub['is_published']?'Unpublish':'Publish' ?></button>
            </form>
            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this lesson?')">
                <input type="hidden" name="action" value="delete_sub">
                <input type="hidden" name="sub_id" value="<?= $sub['id'] ?>">
                <button type="submit" class="btn-danger" style="padding:5px 8px;font-size:11px;">🗑</button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>

    <!-- Add / Edit lesson button -->
    <button onclick="toggleLessonForm('lf-<?= $ch['id'] ?>')" class="btn-outline" style="font-size:11px;padding:8px 16px;margin-top:8px;">
        + Add New Lesson to this Chapter
    </button>

    <!-- New Lesson Form -->
    <div id="lf-<?= $ch['id'] ?>" style="display:none;margin-top:16px;">
        <?php include __DIR__ . '/lesson_form_partial.php'; ?>
    </div>
</div>
<?php endforeach; ?>

<!-- ── EDIT SUBCHAPTER MODAL ──────────────────────────────── -->
<?php if ($edit_sub): ?>
<div style="position:fixed;inset:0;background:rgba(0,0,0,0.6);z-index:400;display:flex;align-items:flex-start;justify-content:center;padding:40px 20px;overflow-y:auto;backdrop-filter:blur(4px);">
    <div style="background:#fff;border-radius:20px;padding:36px;width:100%;max-width:900px;position:relative;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;">
            <h3 style="font-family:'Cormorant Garamond',serif;font-size:26px;color:var(--navy);">✏️ Edit Lesson</h3>
            <a href="content.php" style="color:var(--text-muted);font-size:24px;text-decoration:none;line-height:1;">&times;</a>
        </div>
        <?php
        $form_action = 'edit_subchapter';
        $form_sub_id = $edit_sub['id'];
        $form_title  = $edit_sub['title'];
        $form_content = $edit_sub['content'];
        $form_order  = $edit_sub['order_num'];
        $form_quizzes = $edit_sub_quizzes;
        include __DIR__ . '/lesson_form_partial.php';
        ?>
    </div>
</div>
<?php endif; ?>

<script>
function toggleLessonForm(id) {
    const el = document.getElementById(id);
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
    if (el.style.display === 'block') {
        // Init editor inside this container
        const editor = el.querySelector('.editor-body');
        if (editor && !editor.dataset.initialized) initEditor(editor);
    }
}

// ── Active editor reference ──
let activeEditor = null;
let currentVideoInput = null;

// ── Initialize a contenteditable editor ──────────────────────
function initEditor(el) {
    el.dataset.initialized = '1';
    el.addEventListener('focus', () => { activeEditor = el; });
    el.addEventListener('keyup',  () => syncToHidden(el));
    el.addEventListener('mouseup',() => syncToHidden(el));
    el.addEventListener('input',  () => syncToHidden(el));
    // Set initial content
    const hidden = el.closest('form').querySelector('input[name="content"]');
    if (hidden && hidden.value) {
        el.innerHTML = hidden.value;
    }
    activeEditor = el;
}

function syncToHidden(editor) {
    const hidden = editor.closest('form').querySelector('input[name="content"]');
    if (hidden) hidden.value = editor.innerHTML;
}

function execCmd(cmd, val) {
    if (!activeEditor) return;
    activeEditor.focus();
    document.execCommand(cmd, false, val || null);
    syncToHidden(activeEditor);
}

function setHeading(tag) {
    if (!activeEditor) return;
    activeEditor.focus();
    document.execCommand('formatBlock', false, tag);
    syncToHidden(activeEditor);
}

function setColor(color) {
    if (!activeEditor) return;
    activeEditor.focus();
    document.execCommand('foreColor', false, color);
    syncToHidden(activeEditor);
}

function setFontSize(size) {
    if (!activeEditor) return;
    activeEditor.focus();
    document.execCommand('fontSize', false, size);
    syncToHidden(activeEditor);
}

// ── Video upload ─────────────────────────────────────────────
function triggerVideoUpload(btn) {
    // Find the editor in this form
    const form = btn.closest('form') || btn.closest('.card') || document.querySelector('form');
    activeEditor = form ? form.querySelector('.editor-body') : activeEditor;
    if (!activeEditor) { alert('Please click inside the editor first, then click Insert Video.'); return; }
    activeEditor.focus();
    // Save cursor position
    activeEditor.dataset.savedRange = JSON.stringify(saveRange());
    document.getElementById('video-file-input').click();
}

function saveRange() {
    const sel = window.getSelection();
    if (!sel || !sel.rangeCount) return null;
    const range = sel.getRangeAt(0);
    return { startOffset: range.startOffset, endOffset: range.endOffset };
}

document.getElementById('video-file-input').addEventListener('change', function() {
    if (!this.files || !this.files[0]) return;
    if (!activeEditor) { alert('No editor selected.'); return; }
    uploadVideo(this.files[0], activeEditor);
    this.value = ''; // reset input
});

function uploadVideo(file, editor) {
    const overlay  = document.getElementById('upload-overlay');
    const progFill = document.getElementById('upload-progress');
    const progPct  = document.getElementById('upload-percent');
    const progName = document.getElementById('upload-filename');

    overlay.classList.add('show');
    progName.textContent = file.name + ' (' + (file.size/1024/1024).toFixed(1) + ' MB)';
    progFill.style.width = '0%';

    const formData = new FormData();
    formData.append('video', file);

    const xhr = new XMLHttpRequest();

    xhr.upload.addEventListener('progress', (e) => {
        if (e.lengthComputable) {
            const pct = Math.round((e.loaded / e.total) * 100);
            progFill.style.width = pct + '%';
            progPct.textContent  = pct + '%';
        }
    });

    xhr.addEventListener('load', () => {
        overlay.classList.remove('show');
        let resp;
        try { resp = JSON.parse(xhr.responseText); } catch(e) { alert('Server error during upload.'); return; }
        if (resp.success) {
            insertVideoBlock(editor, resp.url, resp.filename, resp.size);
        } else {
            alert('Upload failed: ' + resp.error);
        }
    });

    xhr.addEventListener('error', () => {
        overlay.classList.remove('show');
        alert('Network error during upload. Check your XAMPP is running and the uploads/videos/ folder exists.');
    });

    xhr.open('POST', '../api/upload_video.php');
    xhr.send(formData);
}

function insertVideoBlock(editor, url, filename, size) {
    editor.focus();

    // Build video block HTML
    const blockId  = 'vb-' + Date.now();
    const videoHtml = `
<div class="video-block" contenteditable="false" id="${blockId}">
    <div class="video-block-label">
        🎬 <span>${filename} · ${size}</span>
        <button class="video-remove-btn" onclick="removeVideoBlock('${blockId}')">✕ Remove</button>
    </div>
    <video controls preload="metadata" style="width:100%">
        <source src="${url}" type="video/mp4">
        Your browser does not support this video format.
    </video>
</div>
<p><br></p>`;

    // Insert at cursor or at end
    const sel = window.getSelection();
    if (sel && sel.rangeCount > 0 && editor.contains(sel.anchorNode)) {
        const range = sel.getRangeAt(0);
        range.collapse(false);
        const frag = document.createRange().createContextualFragment(videoHtml);
        range.insertNode(frag);
    } else {
        editor.insertAdjacentHTML('beforeend', videoHtml);
    }

    // Sync to hidden input
    syncToHidden(editor);

    // Scroll into view
    const block = document.getElementById(blockId);
    if (block) block.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function removeVideoBlock(id) {
    const block = document.getElementById(id);
    if (block) {
        if (confirm('Remove this video from the lesson?')) {
            const editor = block.closest('.editor-body');
            block.remove();
            if (editor) syncToHidden(editor);
        }
    }
}

// ── Auto-init all editors on page load ───────────────────────
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.editor-body').forEach(el => initEditor(el));
});

// ── Quiz builder ─────────────────────────────────────────────
let quizCounters = {};
function addQuizQ(containerId) {
    if (!quizCounters[containerId]) quizCounters[containerId] = 0;
    const i = quizCounters[containerId]++;
    const html = `
    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:18px;margin-bottom:12px;position:relative;">
        <button type="button" onclick="this.parentElement.remove()" style="position:absolute;top:10px;right:10px;background:rgba(239,68,68,0.1);color:#dc2626;border:none;border-radius:4px;padding:2px 8px;cursor:pointer;font-size:12px;">✕</button>
        <div class="form-group"><label>Question ${i+1}</label>
        <input type="text" name="quiz_question[]" placeholder="Enter question..." required></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <div class="form-group"><label>Option A</label><input type="text" name="quiz_a[]" placeholder="Option A..." required></div>
            <div class="form-group"><label>Option B</label><input type="text" name="quiz_b[]" placeholder="Option B..." required></div>
            <div class="form-group"><label>Option C (optional)</label><input type="text" name="quiz_c[]" placeholder="Option C..."></div>
            <div class="form-group"><label>Option D (optional)</label><input type="text" name="quiz_d[]" placeholder="Option D..."></div>
        </div>
        <div class="form-group"><label>Correct Answer</label>
        <select name="quiz_correct[]" style="width:auto">
            <option value="a">A</option><option value="b">B</option>
            <option value="c">C</option><option value="d">D</option>
        </select></div>
    </div>`;
    document.getElementById(containerId).insertAdjacentHTML('beforeend', html);
}
</script>

<?php include 'footer.php'; ?>
