<?php
require_once '../includes/config.php';
requireStudent();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['submit_exam'])) {
    echo json_encode(['error' => 'Invalid request']);
    exit;
}

$db = getDB();
$student_id = $_SESSION['student_id'];
$exam_id    = (int)($_POST['exam_id'] ?? 0);

$exam = $db->query("SELECT * FROM exams WHERE id=$exam_id")->fetch_assoc();
if (!$exam) { echo json_encode(['error' => 'Exam not found']); exit; }

$questions = $db->query("SELECT * FROM exam_questions WHERE exam_id=$exam_id ORDER BY order_num, id")->fetch_all(MYSQLI_ASSOC);

$score   = 0;
$total   = count($questions);
$details = [];
$answers = [];

foreach ($questions as $q) {
    $user_ans   = strtolower($_POST['q_'.$q['id']] ?? '');
    $correct    = strtolower($q['correct_option']);
    $is_correct = ($user_ans === $correct && $user_ans !== '');
    if ($is_correct) $score++;
    $answers[$q['id']] = $user_ans;
    $details[] = [
        'question'       => $q['question'],
        'your_answer'    => $user_ans,
        'your_text'      => $user_ans ? ($q['option_'.$user_ans] ?? '') : '',
        'correct_option' => $correct,
        'correct_text'   => $q['option_'.$correct] ?? '',
        'correct'        => $is_correct,
    ];
}

$pct      = $total > 0 ? round(($score / $total) * 100, 2) : 0;
$passed   = ($pct >= $exam['pass_percentage']) ? 1 : 0;
$ans_json = json_encode($answers);

$stmt = $db->prepare("INSERT INTO exam_attempts (student_id, exam_id, score, total_questions, percentage, passed, answers, submitted_at) VALUES (?,?,?,?,?,?,?,NOW())");
$stmt->bind_param('iiiidss', $student_id, $exam_id, $score, $total, $pct, $passed, $ans_json);
$stmt->execute();

// Notify trainer
$trainer = $db->query("SELECT id FROM trainers WHERE course_id={$exam['course_id']} AND is_verified=1 LIMIT 1")->fetch_assoc();
if ($trainer) {
    $student_name = $_SESSION['student_name'] ?? 'A Student';
    $msg  = "Student '$student_name' completed exam '{$exam['title']}' — Score: $score/$total ($pct%)";
    createNotification($db, 'trainer', $trainer['id'], $msg, '../trainer/exams.php');
}

echo json_encode([
    'score'      => $score,
    'total'      => $total,
    'percentage' => $pct,
    'passed'     => $passed,
    'details'    => $details,
]);
