<?php
require_once '../includes/config.php';
requireTrainer();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['video'])) {
    echo json_encode(['success' => false, 'error' => 'No file uploaded']);
    exit;
}

$file    = $_FILES['video'];
$maxSize = 200 * 1024 * 1024; // 200MB
$allowedExt = ['mp4','webm','ogg','mov','avi','mpg','mpeg'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    $errs = [
        UPLOAD_ERR_INI_SIZE   => 'File too large. Increase upload_max_filesize in php.ini to 200M.',
        UPLOAD_ERR_FORM_SIZE  => 'File too large (form limit).',
        UPLOAD_ERR_PARTIAL    => 'Upload was interrupted. Try again.',
        UPLOAD_ERR_NO_FILE    => 'No file received.',
        UPLOAD_ERR_NO_TMP_DIR => 'No temp directory available.',
        UPLOAD_ERR_CANT_WRITE => 'Cannot write to disk. Check permissions.',
    ];
    echo json_encode(['success' => false, 'error' => $errs[$file['error']] ?? 'Upload error ' . $file['error']]);
    exit;
}

if ($file['size'] > $maxSize) {
    echo json_encode(['success' => false, 'error' => 'File exceeds 200MB limit.']);
    exit;
}

$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($ext, $allowedExt)) {
    echo json_encode(['success' => false, 'error' => 'Invalid type. Allowed: MP4, WebM, OGG, MOV, AVI.']);
    exit;
}

$trainer_id = $_SESSION['trainer_id'];
$filename   = 'vid_' . $trainer_id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$uploadDir  = __DIR__ . '/../uploads/videos/';
$uploadPath = $uploadDir . $filename;

if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
    echo json_encode(['success' => false, 'error' => 'Failed to save. Check uploads/videos/ write permissions.']);
    exit;
}

echo json_encode([
    'success'  => true,
    'url'      => SITE_URL . '/uploads/videos/' . $filename,
    'filename' => $filename,
    'size'     => round($file['size'] / (1024*1024), 2) . ' MB',
]);
