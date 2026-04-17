<?php
session_start();
include '../includes/connect.php';
include '../includes/page_history.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit("Invalid request.");
}

$test_id        = (int)($_POST['test_id'] ?? 0);
$matric_number  = $_POST['matric_number'] ?? '';
$answers        = $_POST['answers'] ?? [];
$time_remaining = $_POST['time_remaining'] ?? null;
$test_duration  = $_POST['test_duration'] ?? null;
$start_time     = $_POST['start_time'] ?? null;
$submission_reason = $_POST['submission_reason'] ?? 'MANUAL'; // NEW: Get submission reason

if (!$test_id || !$matric_number) {
    exit("Missing test data.");
}

/* ============================
   END PROCTORING SESSION (NEW)
============================ */
$proctor_session_id = $_SESSION['proctor_session_id'] ?? null;
if ($proctor_session_id) {
    // Call API to end proctoring session
    $ch = curl_init("http://127.0.0.1:8000/proctor/end/" . $proctor_session_id);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        "reason" => $submission_reason
    ]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $proctor_response = curl_exec($ch);
    curl_close($ch);
    
    // Clear proctoring session
    unset($_SESSION['proctor_session_id']);
    unset($_SESSION['proctoring_active']);
}

/* ============================
   CLEAR EXAM TIMER (NEW)
============================ */
$storage_key = "exam_timer_{$test_id}_{$matric_number}";
// Note: JavaScript localStorage can't be cleared from PHP, 
// but we clear session variables
unset($_SESSION['exam_start_time'][$test_id]);

/* ============================
   START TRANSACTION
============================ */
$conn->begin_transaction();

try {

    /* ============================
       LOCK SUBMISSION ROW
    ============================ */
    $stmt = $conn->prepare("
        SELECT id, status 
        FROM test_submissions 
        WHERE test_id = ? AND matric_number = ?
        ORDER BY id DESC
        LIMIT 1
        FOR UPDATE
    ");
    $stmt->bind_param("is", $test_id, $matric_number);
    $stmt->execute();
    $submission = $stmt->get_result()->fetch_assoc();

    // Already completed → STOP
    if ($submission && $submission['status'] === 'completed') {
        $conn->rollback();
        header("Location: ../student/dashboard.php?error=already_submitted");
        exit();
    }

    if (!$submission) {
        $conn->rollback();
        exit("Submission session not found.");
    }

    $submission_id = (int)$submission['id'];

    /* ============================
       FETCH TEST
    ============================ */
    $test = $conn->query("
        SELECT * FROM tests 
        WHERE id = $test_id AND is_active = 1
    ")->fetch_assoc();

    if (!$test) {
        throw new Exception("Invalid test.");
    }

    /* ============================
       CALCULATE DURATION
    ============================ */
    if ($test_duration && $time_remaining !== null) {
        $duration_used = round($test_duration - ($time_remaining / 60), 2);
    } elseif ($start_time) {
        $duration_used = round((time() - strtotime($start_time)) / 60, 2);
    } else {
        $duration_used = 0;
    }

    /* ============================
       FETCH QUESTIONS
    ============================ */
    $questions = [];
    $qres = $conn->query("
        SELECT * FROM questions 
        WHERE test_id = $test_id AND is_active = 1
    ");
    while ($q = $qres->fetch_assoc()) {
        $questions[] = $q;
    }

    if (empty($questions)) {
        throw new Exception("No questions found.");
    }

    $total_questions = count($questions);
    $total_score = 0;
    $total_marks = 0;
    $correct_count = 0;

    /* ============================
       CLEAR OLD ANSWERS (SAFETY)
    ============================ */
    $conn->query("
        DELETE FROM test_answers 
        WHERE submission_id = $submission_id
    ");

    /* ============================
       MARK QUESTIONS
    ============================ */
    foreach ($questions as $q) {
        $qid = $q['id'];
        $marks = (float)$q['marks'];
        $total_marks += $marks;

        $score = 0;
        $status = 'unmarked';
        $student_answer = null;

        if (isset($answers[$qid])) {
            $student_answer = $answers[$qid];
            if (is_array($student_answer)) {
                $student_answer = implode(',', $student_answer);
            }

            $student_answer = strtoupper(trim($student_answer));

            if (strtolower($q['question_type']) === 'objective') {
                $corrects = array_map('trim', explode(',', strtoupper($q['correct_answers'])));
                $students = array_map('trim', explode(',', $student_answer));

                sort($corrects);
                sort($students);

                if ($corrects === $students) {
                    $score = $marks;
                    $correct_count++;
                }

                $status = 'marked';
                $total_score += $score;
            } else {
                $status = 'pending'; // Essay - needs manual marking
            }
        }

        $stmtAns = $conn->prepare("
            INSERT INTO test_answers
            (submission_id, test_id, question_id, matric_number, student_answer, marks, score, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmtAns->bind_param(
            "iiissdds",
            $submission_id,
            $test_id,
            $qid,
            $matric_number,
            $student_answer,
            $marks,
            $score,
            $status
        );
        $stmtAns->execute();
    }

    /* ============================
       UPDATE SUBMISSION (FINAL)
    ============================ */
    $stmtUp = $conn->prepare("
        UPDATE test_submissions 
        SET status = 'completed',
            duration_used = ?,
            total_score = ?,
            total_marks = ?,
            submitted_via = ?,
            submission_reason = ?
        WHERE id = ?
    ");
    $stmtUp->bind_param("dddssi", $duration_used, $total_score, $total_marks, $submission_reason, $submission_reason, $submission_id);
    $stmtUp->execute();

    /* ============================
       RESULTS TABLE (UPSERT SAFE)
    ============================ */
    $stmtRes = $conn->prepare("
        INSERT INTO results
        (test_id, matric_number, score, total_questions, correct_answers, date_taken, duration_used, status, submitted_via)
        VALUES (?, ?, ?, ?, ?, NOW(), ?, 'completed', 'web')
        ON DUPLICATE KEY UPDATE
            score = VALUES(score),
            correct_answers = VALUES(correct_answers),
            duration_used = VALUES(duration_used)
    ");
    $stmtRes->bind_param(
        "isdiid",
        $test_id,
        $matric_number,
        $total_score,
        $total_questions,
        $correct_count,
        $duration_used
    );
    $stmtRes->execute();

    /* ============================
       CLEAR SESSION ANSWERS (NEW)
    ============================ */
    unset($_SESSION['answers'][$test_id]);
    unset($_SESSION['shuffled_questions'][$test_id . '_' . $matric_number]);

    /* ============================
       COMMIT TRANSACTION
    ============================ */
    $conn->commit();

    // Redirect to results page
    header("Location: ../student/view.php?test_id={$test_id}&submitted=1&reason={$submission_reason}");
    exit();

} catch (Exception $e) {
    $conn->rollback();
    error_log("Submit test error: " . $e->getMessage());
    exit("Submission failed. Please contact admin.");
}
?>