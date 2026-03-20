<?php
require_once '../includes/config.php';
header('Content-Type: application/json');
$db = getDB();
echo json_encode([
    'students' => (int)$db->query("SELECT COUNT(*) as c FROM students WHERE is_verified=1")->fetch_assoc()['c'],
    'trainers' => (int)$db->query("SELECT COUNT(*) as c FROM trainers WHERE is_verified=1")->fetch_assoc()['c'],
    'courses'  => (int)$db->query("SELECT COUNT(*) as c FROM courses")->fetch_assoc()['c'],
    'lessons'  => (int)$db->query("SELECT COUNT(*) as c FROM subchapters WHERE is_published=1")->fetch_assoc()['c'],
]);
?>
