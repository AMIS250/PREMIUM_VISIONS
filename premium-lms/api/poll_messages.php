<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

$role = $_GET['role'] ?? '';
$id   = (int)($_GET['id'] ?? 0);
$last = $_GET['last'] ?? date('Y-m-d H:i:s', strtotime('-30 seconds'));

if (!$role || !$id) { echo json_encode(['new' => false]); exit; }

$db = getDB();
$count = $db->query("SELECT COUNT(*) as c FROM messages WHERE receiver_type='$role' AND receiver_id=$id AND sent_at > '$last' AND is_read=0")->fetch_assoc()['c'];
echo json_encode(['new' => $count > 0, 'count' => $count]);
?>
