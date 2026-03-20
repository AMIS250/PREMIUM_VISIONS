<?php
// Shared partial for Add/Edit subchapter forms
// Variables expected: $form_action, $ch (for add), $form_sub_id (for edit)
// $form_title, $form_content, $form_order, $form_quizzes
$f_action  = $form_action  ?? 'add_subchapter';
$f_sub_id  = $form_sub_id  ?? null;
$f_chap_id = isset($ch) ? $ch['id'] : null;
$f_title   = $form_title   ?? '';
$f_content = $form_content ?? '';
$f_order   = $form_order   ?? 0;
$f_quizzes = $form_quizzes ?? [];
$form_uid  = 'form_' . ($f_sub_id ?? ($f_chap_id ?? rand(100,999)));
$quiz_uid  = 'qc_' . $form_uid;
?>
<div style="background:<?= $f_action==='edit_subchapter'?'#fff':'#f8fafc' ?>;border-radius:12px;padding:24px;border:1px solid #e2e8f0;">
    <h4 style="font-family:'Cormorant Garamond',serif;font-size:20px;color:var(--navy);margin-bottom:20px;">
        <?= $f_action==='edit_subchapter' ? '✏️ Editing Lesson' : '📝 New Lesson' ?>
    </h4>

    <form method="POST" id="<?= $form_uid ?>">
        <input type="hidden" name="action"  value="<?= $f_action ?>">
        <input type="hidden" name="content" id="hidden_content_<?= $form_uid ?>" value="<?= htmlspecialchars($f_content) ?>">
        <?php if ($f_sub_id):  ?><input type="hidden" name="sub_id"    value="<?= $f_sub_id ?>"> <?php endif; ?>
        <?php if ($f_chap_id): ?><input type="hidden" name="chapter_id" value="<?= $f_chap_id ?>"> <?php endif; ?>

        <div style="display:grid;grid-template-columns:3fr 1fr;gap:16px;margin-bottom:18px;">
            <div class="form-group" style="margin:0;">
                <label>Lesson Title</label>
                <input type="text" name="title" required placeholder="e.g. What is HTML?" value="<?= htmlspecialchars($f_title) ?>">
            </div>
            <div class="form-group" style="margin:0;">
                <label>Order #</label>
                <input type="number" name="order_num" min="0" value="<?= $f_order ?: 1 ?>">
            </div>
        </div>

        <!-- ── RICH TEXT EDITOR ── -->
        <div class="form-group">
            <label>Lesson Content</label>
            <div class="editor-wrap">
                <!-- Toolbar -->
                <div class="editor-toolbar">
                    <!-- Heading selector -->
                    <select class="tb-select" onchange="setHeading(this.value); this.value='p'" title="Heading">
                        <option value="p">Paragraph</option>
                        <option value="h1">Heading 1</option>
                        <option value="h2">Heading 2</option>
                        <option value="h3">Heading 3</option>
                    </select>
                    <div class="tb-sep"></div>

                    <!-- Text formatting -->
                    <button type="button" class="tb-btn" onclick="execCmd('bold')"          title="Bold"><b>B</b></button>
                    <button type="button" class="tb-btn" onclick="execCmd('italic')"        title="Italic"><i>I</i></button>
                    <button type="button" class="tb-btn" onclick="execCmd('underline')"     title="Underline"><u>U</u></button>
                    <button type="button" class="tb-btn" onclick="execCmd('strikeThrough')" title="Strikethrough"><s>S</s></button>
                    <div class="tb-sep"></div>

                    <!-- Lists -->
                    <button type="button" class="tb-btn" onclick="execCmd('insertUnorderedList')" title="Bullet List">≡</button>
                    <button type="button" class="tb-btn" onclick="execCmd('insertOrderedList')"   title="Numbered List">1.</button>
                    <div class="tb-sep"></div>

                    <!-- Alignment -->
                    <button type="button" class="tb-btn" onclick="execCmd('justifyLeft')"   title="Align Left">◀</button>
                    <button type="button" class="tb-btn" onclick="execCmd('justifyCenter')" title="Center">◉</button>
                    <button type="button" class="tb-btn" onclick="execCmd('justifyRight')"  title="Align Right">▶</button>
                    <div class="tb-sep"></div>

                    <!-- Blockquote & HR -->
                    <button type="button" class="tb-btn" onclick="execCmd('formatBlock','blockquote')" title="Quote Block">❝</button>
                    <button type="button" class="tb-btn" onclick="execCmd('insertHorizontalRule')"     title="Divider">─</button>
                    <div class="tb-sep"></div>

                    <!-- Text color -->
                    <select class="tb-select" onchange="setColor(this.value); this.value=''" title="Text Color" style="width:90px;">
                        <option value="">🎨 Color</option>
                        <option value="#0a1628">Navy</option>
                        <option value="#c9a96e">Gold</option>
                        <option value="#dc2626">Red</option>
                        <option value="#059669">Green</option>
                        <option value="#2563eb">Blue</option>
                        <option value="#7c3aed">Purple</option>
                        <option value="#000000">Black</option>
                    </select>
                    <div class="tb-sep"></div>

                    <!-- Undo / Redo -->
                    <button type="button" class="tb-btn" onclick="execCmd('undo')" title="Undo">↩</button>
                    <button type="button" class="tb-btn" onclick="execCmd('redo')" title="Redo">↪</button>
                    <div class="tb-sep"></div>

                    <!-- Video insert -->
                    <button type="button" class="tb-video-btn" onclick="triggerVideoUpload(this)" title="Insert Video at cursor position">
                        🎬 Insert Video
                    </button>
                </div>

                <!-- Editor body -->
                <div class="editor-body"
                     contenteditable="true"
                     data-placeholder="Start writing your lesson content here... Use the toolbar above to format text, add headings, lists, and insert videos."
                     id="editor_<?= $form_uid ?>"
                     oninput="document.getElementById('hidden_content_<?= $form_uid ?>').value = this.innerHTML"
                     onfocus="activeEditor = this"
                ></div>
            </div>
        </div>

        <!-- ── QUIZ SECTION ── -->
        <div style="margin-top:24px;padding-top:20px;border-top:2px solid #f1f5f9;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
                <div>
                    <div style="font-size:14px;font-weight:700;color:var(--navy);">📝 End-of-Lesson Quiz</div>
                    <div style="font-size:12px;color:var(--text-muted);">Students must score 60%+ to proceed to the next lesson</div>
                </div>
                <button type="button" onclick="addQuizQ('<?= $quiz_uid ?>')" class="btn-outline" style="font-size:11px;padding:7px 14px;">+ Add Question</button>
            </div>
            <div id="<?= $quiz_uid ?>">
                <?php foreach ($f_quizzes as $qi => $q): ?>
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:18px;margin-bottom:12px;position:relative;">
                    <button type="button" onclick="this.parentElement.remove()" style="position:absolute;top:10px;right:10px;background:rgba(239,68,68,0.1);color:#dc2626;border:none;border-radius:4px;padding:2px 8px;cursor:pointer;font-size:12px;">✕</button>
                    <div class="form-group"><label>Question <?= $qi+1 ?></label>
                    <input type="text" name="quiz_question[]" value="<?= htmlspecialchars($q['question']) ?>" required></div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                        <div class="form-group"><label>Option A</label><input type="text" name="quiz_a[]" value="<?= htmlspecialchars($q['option_a']) ?>" required></div>
                        <div class="form-group"><label>Option B</label><input type="text" name="quiz_b[]" value="<?= htmlspecialchars($q['option_b']) ?>" required></div>
                        <div class="form-group"><label>Option C</label><input type="text" name="quiz_c[]" value="<?= htmlspecialchars($q['option_c']) ?>"></div>
                        <div class="form-group"><label>Option D</label><input type="text" name="quiz_d[]" value="<?= htmlspecialchars($q['option_d']) ?>"></div>
                    </div>
                    <div class="form-group"><label>Correct Answer</label>
                    <select name="quiz_correct[]" style="width:auto">
                        <option value="a" <?= $q['correct_option']==='a'?'selected':'' ?>>A</option>
                        <option value="b" <?= $q['correct_option']==='b'?'selected':'' ?>>B</option>
                        <option value="c" <?= $q['correct_option']==='c'?'selected':'' ?>>C</option>
                        <option value="d" <?= $q['correct_option']==='d'?'selected':'' ?>>D</option>
                    </select></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Submit -->
        <div style="display:flex;gap:12px;margin-top:20px;">
            <button type="submit" class="btn-gold">
                <?= $f_action==='edit_subchapter' ? '💾 Save Changes' : '✦ Create Lesson' ?>
            </button>
            <?php if ($f_action==='edit_subchapter'): ?>
            <a href="content.php" class="btn-outline">Cancel</a>
            <?php else: ?>
            <button type="button" onclick="toggleLessonForm('lf-<?= $f_chap_id ?>')" class="btn-outline">Cancel</button>
            <?php endif; ?>
        </div>
    </form>
</div>

<script>
// Init this editor once DOM is ready (handles forms loaded after page load too)
(function() {
    const editor = document.getElementById('editor_<?= $form_uid ?>');
    const hidden = document.getElementById('hidden_content_<?= $form_uid ?>');
    if (editor && hidden) {
        // Load existing content
        if (hidden.value) {
            editor.innerHTML = hidden.value;
        }
        editor.addEventListener('focus', () => { activeEditor = editor; });
        editor.addEventListener('input', () => { hidden.value = editor.innerHTML; });
        // Set as active on page load if it's an edit form
        <?php if ($f_action === 'edit_subchapter'): ?>
        activeEditor = editor;
        <?php endif; ?>
    }
})();
</script>
