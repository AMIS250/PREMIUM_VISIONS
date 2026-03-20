<?php
require_once '../includes/config.php';
include 'header.php';
$course_id = $student['course_id'];
$books = $db->query("SELECT b.*, t.first_name, t.last_name FROM library_books b JOIN trainers t ON b.trainer_id=t.id WHERE b.course_id=$course_id ORDER BY b.uploaded_at DESC")->fetch_all(MYSQLI_ASSOC);
?>
<div class="section-title">Digital Library</div>
<div class="section-sub">Books and resources uploaded by your trainer</div>

<?php if (empty($books)): ?>
<div class="card" style="text-align:center;padding:60px;">
    <div style="font-size:60px;margin-bottom:16px;">📚</div>
    <h3 style="font-family:'Cormorant Garamond',serif;font-size:24px;color:var(--navy);margin-bottom:8px;">Library Coming Soon</h3>
    <p style="color:var(--text-muted);">Your trainer will upload books and resources here.</p>
</div>
<?php else: ?>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:20px;">
<?php foreach ($books as $b): ?>
<div class="card" style="padding:0;overflow:hidden;">
    <div style="aspect-ratio:3/4;background:linear-gradient(135deg,var(--navy),#1a3a5c);position:relative;overflow:hidden;">
        <?php if ($b['thumbnail']): ?>
        <img src="../uploads/thumbnails/<?= htmlspecialchars($b['thumbnail']) ?>" style="width:100%;height:100%;object-fit:cover;">
        <?php else: ?>
        <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:64px;">📖</div>
        <?php endif; ?>
    </div>
    <div style="padding:16px;">
        <h4 style="font-family:'Cormorant Garamond',serif;font-size:16px;color:var(--navy);margin-bottom:6px;"><?= htmlspecialchars($b['title']) ?></h4>
        <p style="font-size:11px;color:var(--text-muted);margin-bottom:12px;"><?= htmlspecialchars(substr($b['description'],0,80)) ?>...</p>
        <p style="font-size:10px;color:var(--gold);margin-bottom:10px;">By <?= htmlspecialchars($b['first_name'].' '.$b['last_name']) ?></p>
        <?php if ($b['file_path']): ?>
        <a href="../uploads/books/<?= htmlspecialchars($b['file_path']) ?>" target="_blank" class="btn-gold" style="display:block;text-align:center;font-size:11px;padding:8px;">Read / Download</a>
        <?php endif; ?>
    </div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php include 'footer.php'; ?>
