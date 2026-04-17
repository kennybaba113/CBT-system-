<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['matric_number'])) {
    echo json_encode(["status" => "error", "message" => "Not logged in"]);
    exit;
}

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

if (!$data || !isset($data['test_id']) || !isset($data['question_id'])) {
    echo json_encode(["status" => "error", "message" => "Invalid data"]);
    exit;
}

$test_id = intval($data['test_id']);
$question_id = intval($data['question_id']);
$answer = $data['answer'];
$matric_number = $_SESSION['matric_number'];

// Save to session
if (!isset($_SESSION['answers'])) {
    $_SESSION['answers'] = [];
}
if (!isset($_SESSION['answers'][$test_id])) {
    $_SESSION['answers'][$test_id] = [];
}
$_SESSION['answers'][$test_id][$question_id] = $answer;

// Save to database (using test_answers table to match submit_test.php)
include '../includes/connect.php';

$submission_id = $_SESSION['resume_submission_id'] ?? 0;

if ($submission_id > 0) {
    // Check if answer already exists
    $check_sql = "SELECT id FROM test_answers 
                  WHERE submission_id = ? AND question_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ii", $submission_id, $question_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    $answer_text = is_array($answer) ? implode(',', $answer) : $answer;
    
    if ($check_result->num_rows > 0) {
        // Update existing
        $update_sql = "UPDATE test_answers 
                       SET student_answer = ? 
                       WHERE submission_id = ? AND question_id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("sii", $answer_text, $submission_id, $question_id);
        $update_stmt->execute();
    } else {
        // Insert new (minimal fields, submit_test will fill rest)
        $insert_sql = "INSERT INTO test_answers 
                       (submission_id, test_id, question_id, matric_number, student_answer, status)
                       VALUES (?, ?, ?, ?, ?, 'unmarked')";
        $insert_stmt = $conn->prepare($insert_sql);
        $insert_stmt->bind_param("iiiss", $submission_id, $test_id, $question_id, $matric_number, $answer_text);
        $insert_stmt->execute();
    }
}

echo json_encode([
    "status" => "success",
    "message" => "Answer saved"
]);
?>