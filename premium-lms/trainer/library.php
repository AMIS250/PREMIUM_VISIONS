<?php
require_once '../includes/config.php';
include 'header.php';
$trainer_id = $_SESSION['trainer_id'];
$course_id  = $trainer['course_id'];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_book'])) {
    $bid = (int)$_POST['delete_book'];
    $db->query("DELETE FROM library_books WHERE id=$bid AND trainer_id=$trainer_id");
    $success = 'Book removed from library.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_book'])) {
    $title = sanitize($_POST['title'] ?? '');
    $desc  = sanitize($_POST['description'] ?? '');
    $file_path = ''; $thumb_path = '';

    if (isset($_FILES['book']) && $_FILES['book']['error'] === 0) {
        $ext = pathinfo($_FILES['book']['name'], PATHINFO_EXTENSION);
        $fname = 'book_'.time().'.'.$ext;
        move_uploaded_file($_FILES['book']['tmp_name'], '../uploads/books/'.$fname);
        $file_path = $fname;
    }
    if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === 0) {
        $ext = pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION);
        $tname = 'thumb_'.time().'.'.$ext;
        move_uploaded_file($_FILES['thumbnail']['tmp_name'], '../uploads/thumbnails/'.$tname);
        $thumb_path = $tname;
    }
    if ($title) {
        $stmt = $db->prepare("INSERT INTO library_books (trainer_id, course_id, title, description, file_path, thumbnail) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param('iissss', $trainer_id, $course_id, $title, $desc, $file_path, $thumb_path);
        $stmt->execute();
        $success = 'Book uploaded successfully!';
    }
}

$books = $db->query("SELECT * FROM library_books WHERE course_id=$course_id ORDER BY uploaded_at DESC")->fetch_all(MYSQLI_ASSOC);
?>
<div class="section-title">Digital Library</div>
<div class="section-sub">Upload books and resources for your students</div>
<?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
<div class="card" style="margin-bottom:24px;">
    <div class="card-header"><span class="card-title">➕ Upload New Book</span></div>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="upload_book" value="1">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
            <div class="form-group"><label>Book Title</label><input type="text" name="title" required></div>
            <div class="form-group"><label>Thumbnail Image</label><input type="file" name="thumbnail" accept="image/*"></div>
        </div>
        <div class="form-group"><label>Description</label><textarea name="description" rows="3"></textarea></div>
        <div class="form-group"><label>Book File (PDF, DOC, etc.)</label><input type="file" name="book"></div>
        <button type="submit" class="btn-gold">Upload Book ✦</button>
    </form>
</div>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:20px;">
<?php foreach ($books as $b): ?>
<div class="card" style="padding:0;overflow:hidden;">
    <div style="aspect-ratio:3/4;background:linear-gradient(135deg,var(--navy),#1a3a5c);display:flex;align-items:center;justify-content:center;font-size:60px;overflow:hidden;">
        <?php if ($b['thumbnail']): ?><img src="../uploads/thumbnails/<?= htmlspecialchars($b['thumbnail']) ?>" style="width:100%;height:100%;object-fit:cover;"><?php else: ?>📖<?php endif; ?>
    </div>
    <div style="padding:14px;">
        <h4 style="font-family:'Cormorant Garamond',serif;font-size:15px;color:var(--navy);margin-bottom:4px;"><?= htmlspecialchars($b['title']) ?></h4>
        <p style="font-size:11px;color:var(--text-muted);margin-bottom:8px;"><?= htmlspecialchars(substr($b['description'],0,60)) ?>...</p>
        <form method="POST" onsubmit="return confirm('Delete this book?')">
            <input type="hidden" name="delete_book" value="<?= $b['id'] ?>">
            <button type="submit" class="btn-danger" style="font-size:10px;padding:4px 10px;">Delete</button>
        </form>
    </div>
</div>
<?php endforeach; ?>
</div>
<?php include 'footer.php'; ?>
<?php
