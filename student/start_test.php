<?php
session_start();
include '../includes/connect.php';
include '../includes/page_history.php';

/* =========================
   PAGE HISTORY CLEANUP
========================= */
if (!empty($_SESSION['page_history'])) {
    array_pop($_SESSION['page_history']);
}

/* =========================
   BASIC VALIDATION
========================= */
if (!isset($_GET['test_id'])) {
    die("No test selected.");
}

$test_id = intval($_GET['test_id']);
$matric_number = $_SESSION['matric_number'] ?? null;

if (!$matric_number) {
    header("Location: ../login.php");
    exit();
}

/* =========================
   CHECK IF RULES AGREED
========================= */
if (!isset($_SESSION['rules_agreed'][$test_id])) {
    header("Location: ../student/rule.php?test_id={$test_id}");
    exit();
}

/* =========================
   CHECK TEST SUBMISSION STATUS
========================= */
$check_sql = "SELECT id, date_taken, duration_used, submitted_via, status 
              FROM test_submissions 
              WHERE test_id = ? AND matric_number = ?
              ORDER BY id DESC LIMIT 1";

$stmt = $conn->prepare($check_sql);
$stmt->bind_param("is", $test_id, $matric_number);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();

    if ($row['status'] === 'completed') {
        echo "
        <div style='max-width:600px;margin:100px auto;text-align:center;'>
            <h3>You have already taken this test.</h3>
            <p><strong>Date Taken:</strong> {$row['date_taken']}</p>
            <p><strong>Duration Used:</strong> {$row['duration_used']} minutes</p>
            <p><strong>Submitted Via:</strong> {$row['submitted_via']}</p>
            <a href='../student/dashboard.php'>Return to Dashboard</a>
        </div>";
        exit();
    } elseif ($row['status'] === 'in_progress') {
        $_SESSION['resume_submission_id'] = $row['id'];
        $_SESSION['resume_test_id'] = $test_id;
    }
} else {
    $new_sql = "INSERT INTO test_submissions 
        (test_id, matric_number, date_taken, duration_used, total_score, total_marks, status, submitted_via)
        VALUES (?, ?, NOW(), 0, 0, 0, 'in_progress', 'web')";
    $stmt2 = $conn->prepare($new_sql);
    $stmt2->bind_param("is", $test_id, $matric_number);
    $stmt2->execute();

    $_SESSION['resume_submission_id'] = $stmt2->insert_id;
    $_SESSION['resume_test_id'] = $test_id;
}

/* =========================
   FETCH TEST DETAILS FROM APPROVED_TESTS
========================= */
$test_stmt = $conn->prepare("
    SELECT * FROM approved_tests 
    WHERE test_id = ? AND is_active = 1
");
$test_stmt->bind_param("i", $test_id);
$test_stmt->execute();
$test = $test_stmt->get_result()->fetch_assoc();

if (!$test) {
    die("Test is not approved or not active. Please contact administrator.");
}

/* =========================
   REMOVE FACE VERIFICATION CHECK
   Go straight to proctoring
========================= */
// DELETED: Face verification check block
// Now proctoring handles identity verification continuously

/* =========================
   FETCH QUESTIONS
========================= */
$lecturers_stmt = $conn->prepare("
    SELECT DISTINCT q.created_by as lecturer_id, l.full_name
    FROM questions q
    JOIN lecturers l ON q.created_by = l.id
    WHERE q.test_id = ? AND q.is_active = 1
");
$lecturers_stmt->bind_param("i", $test_id);
$lecturers_stmt->execute();
$lecturers_result = $lecturers_stmt->get_result();

$lecturer_names = [];
while ($lect = $lecturers_result->fetch_assoc()) {
    $lecturer_names[$lect['lecturer_id']] = $lect['full_name'];
}

$questions_stmt = $conn->prepare("
    SELECT q.*, q.created_by as lecturer_id
    FROM questions q
    WHERE q.test_id = ? AND q.is_active = 1
    ORDER BY q.id ASC
");
$questions_stmt->bind_param("i", $test_id);
$questions_stmt->execute();
$questions_result = $questions_stmt->get_result();

$all_questions = [];
while ($row = $questions_result->fetch_assoc()) {
    $all_questions[] = $row;
}

$total_questions = count($all_questions);

if ($total_questions === 0) {
    die("No questions found for this test.");
}

/* =========================
   SHUFFLE QUESTIONS
========================= */
$shuffle_key = "shuffled_questions_{$test_id}_{$matric_number}";

if (!isset($_SESSION[$shuffle_key])) {
    shuffle($all_questions);
    $_SESSION[$shuffle_key] = array_column($all_questions, 'id');
}

$question_map = [];
foreach ($all_questions as $q) {
    $question_map[$q['id']] = $q;
}

$questions = [];
foreach ($_SESSION[$shuffle_key] as $qid) {
    if (isset($question_map[$qid])) {
        $questions[] = $question_map[$qid];
    }
}

$duration = (int)($test['duration'] ?? 30);

// Store test info
$_SESSION['test_info'][$test_id] = [
    'total_questions' => $total_questions,
    'duration' => $duration,
    'course_title' => $test['course_title']
];

/* =========================
   PAGINATION SETUP
========================= */
$questions_per_page = 10;
$total_pages = ceil($total_questions / $questions_per_page);
$current_page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$current_page = max(1, min($current_page, $total_pages));
$start_index = ($current_page - 1) * $questions_per_page;
$page_questions = array_slice($questions, $start_index, $questions_per_page);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title><?php echo htmlspecialchars($test['course_title']); ?> - Secure Exam</title>
<link href="../assets/css/bootstrap.min.css" rel="stylesheet">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<style>
/* Proctoring Status Panel */
#proctorPanel {
    position: fixed;
    top: 10px;
    right: 10px;
    background: rgba(0,0,0,0.8);
    color: white;
    padding: 15px;
    border-radius: 10px;
    z-index: 1000;
    font-size: 12px;
    min-width: 200px;
    border: 2px solid #0b8457;
}

#proctorPanel.critical { border-color: #e74c3c; background: rgba(231,76,60,0.9); }
#proctorPanel.warning { border-color: #f39c12; background: rgba(243,156,18,0.9); }

.proctor-status {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
}

.status-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #0b8457;
    animation: pulse 2s infinite;
}

.status-dot.warning { background: #f39c12; }
.status-dot.critical { background: #e74c3c; animation: pulse 0.5s infinite; }

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
}

.risk-bar {
    width: 100%;
    height: 6px;
    background: rgba(255,255,255,0.2);
    border-radius: 3px;
    margin-top: 8px;
    overflow: hidden;
}

.risk-fill {
    height: 100%;
    background: #0b8457;
    transition: width 0.3s, background 0.3s;
    width: 0%;
}

.risk-fill.warning { background: #f39c12; }
.risk-fill.critical { background: #e74c3c; }

.violation-list {
    margin-top: 10px;
    font-size: 11px;
    max-height: 100px;
    overflow-y: auto;
}

.violation-item {
    padding: 4px 8px;
    margin: 2px 0;
    background: rgba(255,255,255,0.1);
    border-radius: 4px;
    border-left: 3px solid #e74c3c;
}

/* Hidden video for proctoring */
#proctorVideo {
    position: fixed;
    bottom: 10px;
    right: 10px;
    width: 160px;
    height: 120px;
    border: 2px solid #0b8457;
    border-radius: 8px;
    z-index: 1000;
    opacity: 0.8;
    transform: scaleX(-1); /* Mirror */
}

/* Alert Modal */
#alertModal {
    display: none;
    position: fixed;
    top: 0; left: 0; width: 100%; height: 100%;
    background: rgba(0,0,0,0.9);
    z-index: 99999;
    justify-content: center;
    align-items: center;
    flex-direction: column;
}

#alertModal.active { display: flex; }

.alert-box {
    background: #e74c3c;
    color: white;
    padding: 30px;
    border-radius: 15px;
    text-align: center;
    max-width: 400px;
}

.alert-title {
    font-size: 24px;
    margin-bottom: 15px;
}

.alert-message {
    font-size: 16px;
    margin-bottom: 20px;
}

/* Base styles */
body {
    background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);
    font-family: 'Poppins', sans-serif;
    min-height: 100vh;
    margin: 0;
    padding: 0;
    color: #fff;
    overflow-x: hidden;
}

.container {
    width: 100%;
    max-width: 900px;
    padding: 12px;
    margin: auto;
}

/* Question card styles */
.question-card {
    margin-bottom: 30px;
    padding: 25px;
    background: rgba(255,255,255,0.05);
    border-radius: 12px;
    border-left: 4px solid #0b8457;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
}

.question-meta {
    margin-bottom: 15px;
    color: #aaa;
    font-size: 14px;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.question-type-badge {
    padding: 3px 10px;
    border-radius: 15px;
    font-size: 11px;
    font-weight: bold;
}

.badge-essay { background: #e67e22; color: white; }
.badge-mcq { background: #3498db; color: white; }

/* Image styles */
.question-image-container {
    margin: 20px 0;
    text-align: center;
    background: rgba(0,0,0,0.2);
    padding: 20px;
    border-radius: 10px;
    border: 2px solid rgba(255,255,255,0.1);
}

.question-image {
    max-width: 100%;
    max-height: 400px;
    border-radius: 8px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.4);
    cursor: pointer;
    transition: transform 0.3s ease;
    display: block;
    margin: 0 auto;
}

.question-image:hover {
    transform: scale(1.02);
}

.image-caption {
    font-size: 12px;
    color: #aaa;
    margin-top: 10px;
    font-style: italic;
}

.image-error {
    display: none;
    color: #e74c3c;
    padding: 15px;
    background: rgba(231, 76, 60, 0.1);
    border-radius: 8px;
    border: 1px solid #e74c3c;
    margin-top: 10px;
}

/* Form styles */
.form-check {
    padding: 12px;
    margin: 8px 0;
    background: rgba(255,255,255,0.03);
    border-radius: 8px;
    transition: background 0.2s;
    cursor: pointer;
}

.form-check:hover {
    background: rgba(255,255,255,0.08);
}

.form-check-input {
    cursor: pointer;
    margin-right: 10px;
}

.form-check-label {
    cursor: pointer;
    font-size: 15px;
    margin-left: 5px;
}

textarea.form-control {
    background: rgba(0,0,0,0.2);
    color: white;
    border: 1px solid rgba(255,255,255,0.2);
    resize: vertical;
    font-size: 15px;
}

textarea.form-control:focus {
    background: rgba(0,0,0,0.3);
    color: white;
    border-color: #0b8457;
    box-shadow: 0 0 10px rgba(11, 132, 87, 0.3);
}

/* Pagination styles */
.pagination-container {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 15px;
    margin: 40px 0;
    padding: 25px;
    background: rgba(255,255,255,0.05);
    border-radius: 12px;
    flex-wrap: wrap;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
}

.pagination-btn {
    padding: 12px 25px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-weight: bold;
    transition: all 0.3s;
    min-width: 130px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    font-size: 14px;
}

.pagination-btn:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0,0,0,0.3);
}

.pagination-btn:disabled {
    opacity: 0.4;
    cursor: not-allowed;
    transform: none !important;
}

.btn-prev { background: #34495e; color: white; }
.btn-next { background: #0b8457; color: white; }
.btn-submit { 
    background: #e74c3c; 
    color: white; 
    min-width: 150px;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% { box-shadow: 0 0 0 0 rgba(231, 76, 60, 0.4); }
    70% { box-shadow: 0 0 0 10px rgba(231, 76, 60, 0); }
    100% { box-shadow: 0 0 0 0 rgba(231, 76, 60, 0); }
}

.page-indicator {
    color: white;
    font-weight: bold;
    padding: 0 20px;
    font-size: 16px;
    text-align: center;
}

.question-counter {
    text-align: center;
    color: #aaa;
    margin-bottom: 25px;
    font-size: 15px;
    background: rgba(255,255,255,0.05);
    padding: 15px;
    border-radius: 8px;
}

/* Quick page navigation */
.page-numbers {
    text-align: center;
    margin-top: 20px;
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 8px;
}

.page-number {
    padding: 10px 16px;
    text-decoration: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    transition: all 0.3s;
    min-width: 40px;
}

.page-number.active {
    background: #0b8457;
    color: white;
    box-shadow: 0 4px 10px rgba(11, 132, 87, 0.3);
}

.page-number:not(.active) {
    background: rgba(255,255,255,0.1);
    color: #aaa;
}

.page-number:not(.active):hover {
    background: rgba(255,255,255,0.2);
    color: white;
    transform: translateY(-2px);
}

/* Timer */
.timer-display {
    text-align: center;
    margin: 25px 0;
    padding: 20px;
    background: rgba(0,0,0,0.2);
    border-radius: 12px;
    border: 2px solid rgba(11, 132, 87, 0.3);
}

.timer-text {
    font-size: 32px;
    font-weight: bold;
    color: #0b8457;
    text-shadow: 0 2px 4px rgba(0,0,0,0.3);
    font-family: 'Courier New', monospace;
}

/* Image modal */
.image-modal {
    display: none;
    position: fixed;
    z-index: 10000;
    padding-top: 50px;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.95);
    backdrop-filter: blur(5px);
}

.image-modal-content {
    margin: auto;
    display: block;
    max-width: 90%;
    max-height: 85%;
    border-radius: 8px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.5);
}

.image-modal-close {
    position: absolute;
    top: 20px;
    right: 40px;
    color: #f1f1f1;
    font-size: 40px;
    font-weight: bold;
    cursor: pointer;
    transition: color 0.3s;
}

.image-modal-close:hover {
    color: #e74c3c;
}

/* Toast notification */
.toast-notification {
    position: fixed;
    top: 100px;
    left: 50%;
    transform: translateX(-50%);
    padding: 15px 30px;
    border-radius: 8px;
    z-index: 10000;
    font-weight: bold;
    box-shadow: 0 4px 15px rgba(0,0,0,0.3);
    animation: slideDown 0.3s ease;
}

@keyframes slideDown {
    from { transform: translate(-50%, -20px); opacity: 0; }
    to { transform: translate(-50%, 0); opacity: 1; }
}

.toast-success { background: #0b8457; color: white; }
.toast-warning { background: #e74c3c; color: white; }
</style>
</head>

<body>

<!-- Proctoring Panel -->
<div id="proctorPanel">
    <div class="proctor-status">
        <div class="status-dot" id="statusDot"></div>
        <span id="statusText">Initializing...</span>
    </div>
    <div>Risk Score: <span id="riskScore">0%</span></div>
    <div class="risk-bar">
        <div class="risk-fill" id="riskFill"></div>
    </div>
    <div class="violation-list" id="violationList"></div>
</div>

<!-- Hidden Video for Proctoring -->
<video id="proctorVideo" autoplay playsinline muted></video>

<!-- Alert Modal -->
<div id="alertModal">
    <div class="alert-box">
        <div class="alert-title" id="alertTitle">⚠️ Warning</div>
        <div class="alert-message" id="alertMessage">Violation detected!</div>
        <button onclick="dismissAlert()" style="padding: 10px 30px; background: white; color: #e74c3c; border: none; border-radius: 5px; font-weight: bold; cursor: pointer;">I Understand</button>
    </div>
</div>

<div class="container">
    
    <!-- Timer Display -->
    <div class="timer-display">
        <div style="font-size: 14px; color: #aaa; margin-bottom: 5px;">Time Remaining</div>
        <div class="timer-text" id="timer">--:--</div>
    </div>

    <!-- Page Info -->
    <div class="question-counter">
        <strong>Questions <?php echo $start_index + 1; ?> - <?php echo min($start_index + count($page_questions), $total_questions); ?> of <?php echo $total_questions; ?></strong>
        <span style="margin-left: 15px; color: #0b8457;">Page <?php echo $current_page; ?> of <?php echo $total_pages; ?></span>
    </div>

    <form id="testForm" method="POST" action="submit_test.php">
        <input type="hidden" name="test_id" value="<?php echo $test_id; ?>">
        <input type="hidden" name="submission_id" value="<?php echo $_SESSION['resume_submission_id']; ?>">
        <input type="hidden" name="submission_reason" id="submissionReason" value="MANUAL">
        <input type="hidden" name="current_page" value="<?php echo $current_page; ?>">
        <input type="hidden" name="total_pages" value="<?php echo $total_pages; ?>">

        <?php 
        $qno = $start_index + 1;
        foreach ($page_questions as $q): 
            $lecturer_name = $lecturer_names[$q['lecturer_id']] ?? 'Unknown';
            $is_multiple = (strpos($q['correct_answers'] ?? '', ',') !== false);
            $question_type = strtolower($q['question_type'] ?? 'objective');
            
            $image_url = '';
            if (!empty($q['diagram'])) {
                $image_url = '../uploads/questions/' . htmlspecialchars($q['diagram']);
            }
        ?>
          <div class="question-card" data-qno="<?php echo $qno; ?>" data-question-id="<?php echo $q['id']; ?>">
            
            <div class="question-meta">
                <span style="color: #0b8457; font-weight: bold;">Question <?php echo $qno; ?></span>
                <span>of <?php echo $total_questions; ?></span>
                <span style="color: #666;">|</span>
                <span>By <?php echo htmlspecialchars($lecturer_name); ?></span>
                <?php if ($question_type === 'essay'): ?>
                    <span class="question-type-badge badge-essay">ESSAY</span>
                <?php else: ?>
                    <span class="question-type-badge badge-mcq">MCQ</span>
                <?php endif; ?>
            </div>
            
            <h6 style="font-size: 16px; line-height: 1.6; margin-bottom: 15px;"><?php echo nl2br(htmlspecialchars($q['question_text'])); ?></h6>

            <?php if (!empty($q['diagram'])): ?>
              <div class="question-image-container">
                <img src="<?php echo $image_url; ?>" 
                     class="question-image" 
                     id="img_<?php echo $q['id']; ?>"
                     alt="Question Diagram"
                     onclick="enlargeImage(this.src)"
                     onerror="handleImageError(this, '<?php echo $q['id']; ?>')"
                     loading="lazy">
                
                <div class="image-caption">🔍 Click image to enlarge</div>
                
                <div id="img_error_<?php echo $q['id']; ?>" class="image-error">
                    ⚠️ Failed to load image. Please contact support if this persists.
                </div>
              </div>
            <?php endif; ?>

            <?php if ($question_type === 'objective'): ?>
              <div style="margin-top: 20px;">
                <?php
                  $options = [
                    'A' => $q['option_a'], 
                    'B' => $q['option_b'], 
                    'C' => $q['option_c'], 
                    'D' => $q['option_d']
                  ];

                  foreach ($options as $key => $val):
                    if (trim($val) == '') continue;
                    
                    $is_checked = '';
                    if (isset($_SESSION['answers'][$test_id][$q['id']])) {
                        $saved = $_SESSION['answers'][$test_id][$q['id']];
                        if ($is_multiple) {
                            $is_checked = (is_array($saved) && in_array($key, $saved)) ? 'checked' : '';
                        } else {
                            $is_checked = ($saved == $key) ? 'checked' : '';
                        }
                    }
                ?>
                  <div class="form-check" onclick="document.getElementById('q<?php echo $q['id'] . $key; ?>').click()">
                    <input class="form-check-input" 
                           type="<?php echo $is_multiple ? 'checkbox' : 'radio'; ?>" 
                           name="answers[<?php echo $q['id']; ?>]<?php echo $is_multiple ? '[]' : ''; ?>" 
                           value="<?php echo $key; ?>" 
                           id="q<?php echo $q['id'] . $key; ?>"
                           <?php echo $is_checked; ?>
                           onchange="saveAnswer(<?php echo $q['id']; ?>, '<?php echo $is_multiple ? 'multiple' : 'single'; ?>')"
                           onclick="event.stopPropagation()">
                    <label class="form-check-label" for="q<?php echo $q['id'] . $key; ?>" onclick="event.stopPropagation()">
                      <strong style="color: #0b8457; margin-right: 8px;"><?php echo $key; ?>.</strong> 
                      <?php echo htmlspecialchars($val); ?>
                    </label>
                  </div>
                <?php endforeach; ?>
              </div>

            <?php else: ?>
              <div style="margin-top: 20px;">
                <?php
                $saved_essay = $_SESSION['answers'][$test_id][$q['id']] ?? '';
                ?>
                <textarea class="form-control" 
                          name="answers[<?php echo $q['id']; ?>]" 
                          id="essay_<?php echo $q['id']; ?>"
                          rows="8" 
                          placeholder="Type your detailed answer here... (<?php echo $q['marks']; ?> mark<?php echo $q['marks'] > 1 ? 's' : ''; ?>)"
                          oninput="saveEssay(<?php echo $q['id']; ?>); updateWordCount(<?php echo $q['id']; ?>)"><?php echo htmlspecialchars($saved_essay); ?></textarea>
                <div style="font-size: 13px; color: #aaa; margin-top: 10px; display: flex; justify-content: space-between; align-items: center;">
                  <span><span id="wordCount<?php echo $q['id']; ?>" style="color: #0b8457; font-weight: bold;">0</span> words</span>
                  <span>Minimum: 50 words</span>
                </div>
              </div>
            <?php endif; ?>
          </div>
        <?php 
        $qno++;
        endforeach; 
        ?>

        <!-- Navigation Buttons -->
        <div class="pagination-container">
            <?php if ($current_page > 1): ?>
                <a href="?test_id=<?php echo $test_id; ?>&page=<?php echo $current_page - 1; ?>" class="pagination-btn btn-prev" onclick="saveTimerBeforeNavigate()">
                    ← Previous
                </a>
            <?php else: ?>
                <button type="button" class="pagination-btn btn-prev" disabled>← Previous</button>
            <?php endif; ?>

            <div class="page-indicator">
                Page <?php echo $current_page; ?> of <?php echo $total_pages; ?>
            </div>

            <?php if ($current_page < $total_pages): ?>
                <a href="?test_id=<?php echo $test_id; ?>&page=<?php echo $current_page + 1; ?>" class="pagination-btn btn-next" onclick="saveTimerBeforeNavigate()">
                    Next →
                </a>
            <?php else: ?>
                <button type="button" class="pagination-btn btn-submit" onclick="confirmSubmit()">
                    Submit Exam ✓
                </button>
            <?php endif; ?>
        </div>

        <!-- Quick Page Navigation -->
        <div class="page-numbers">
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?test_id=<?php echo $test_id; ?>&page=<?php echo $i; ?>" 
                   class="page-number <?php echo $i == $current_page ? 'active' : ''; ?>"
                   onclick="saveTimerBeforeNavigate()"
                   title="Go to page <?php echo $i; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
        </div>

    </form>
</div>

<!-- Image Modal -->
<div id="imageModal" class="image-modal" onclick="closeImageModal()">
    <span class="image-modal-close">&times;</span>
    <img class="image-modal-content" id="modalImage">
</div>

<script>
// ================= CONFIGURATION =================
const CONFIG = {
    testId: <?php echo $test_id; ?>,
    matricNumber: "<?php echo $matric_number; ?>",
    duration: <?php echo $duration; ?>,
    currentPage: <?php echo $current_page; ?>,
    totalPages: <?php echo $total_pages; ?>,
    apiUrl: "http://127.0.0.1:8000"  // Change to https if your backend supports it
};

// ================= STATE =================
let timeLeft;
let isSubmitted = false;
let proctorWs = null;
let proctorSessionId = null;
let videoStream = null;
let canvas = document.createElement('canvas');
let ctx = canvas.getContext('2d');

// ================= INITIALIZATION =================
$(document).ready(async function() {  // Added async here
    initTimer();
    await initProctoring();  // Added await here
    setupCheatDetection();
    
    // Initialize word counts
    document.querySelectorAll('textarea[id^="essay_"]').forEach(textarea => {
        const qid = textarea.id.replace('essay_', '');
        updateWordCount(qid);
    });
});

// ================= TIMER (FIXED - No Restart) =================
function initTimer() {
    const storageKey = `exam_timer_${CONFIG.testId}_${CONFIG.matricNumber}`;
    const savedTime = localStorage.getItem(storageKey);
    const savedExpiry = localStorage.getItem(storageKey + '_expiry');
    
    if (savedExpiry) {
        const now = Date.now();
        const expiry = parseInt(savedExpiry);
        const remaining = Math.floor((expiry - now) / 1000);
        
        if (remaining > 0) {
            timeLeft = remaining;
        } else {
            timeLeft = 0;
            submitExam('TIME_UP');
            return;
        }
    } else {
        timeLeft = CONFIG.duration * 60;
        const expiry = Date.now() + (timeLeft * 1000);
        localStorage.setItem(storageKey + '_expiry', expiry);
    }
    
    startTimer();
}

function startTimer() {
    const timerEl = document.getElementById('timer');
    const storageKey = `exam_timer_${CONFIG.testId}_${CONFIG.matricNumber}`;
    
    const interval = setInterval(() => {
        if (isSubmitted) {
            clearInterval(interval);
            localStorage.removeItem(storageKey);
            localStorage.removeItem(storageKey + '_expiry');
            return;
        }
        
        const minutes = Math.floor(timeLeft / 60);
        const seconds = timeLeft % 60;
        timerEl.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
        
        if (timeLeft <= 300) timerEl.style.color = '#ffaa00';
        if (timeLeft <= 60) timerEl.style.color = '#ff0000';
        
        if (timeLeft <= 0) {
            clearInterval(interval);
            localStorage.removeItem(storageKey);
            localStorage.removeItem(storageKey + '_expiry');
            submitExam('TIME_UP');
        }
        timeLeft--;
    }, 1000);
}

function saveTimerBeforeNavigate() {
    if (proctorWs && proctorWs.readyState === WebSocket.OPEN) {
        proctorWs.close();
    }
}

// ================= PROCTORING (WEBSOCKET) - FIXED =================
async function initProctoring() {
    const video = document.getElementById('proctorVideo');
    const statusText = document.getElementById('statusText');
    const statusDot = document.getElementById('statusDot');
    
    try {
        // Step 1: Initialize camera FIRST (before API call)
        console.log('Requesting camera access...');
        
        videoStream = await navigator.mediaDevices.getUserMedia({ 
            video: { 
                facingMode: "user", 
                width: { ideal: 640 }, 
                height: { ideal: 480 } 
            },
            audio: false
        });
        
        // Set video source
        video.srcObject = videoStream;
        
        // Wait for video to be ready
        await new Promise((resolve, reject) => {
            video.onloadedmetadata = () => {
                video.play();
                resolve();
            };
            video.onerror = reject;
            setTimeout(() => reject(new Error('Video load timeout')), 10000);
        });
        
        console.log('Camera initialized successfully');
        
        // Step 2: Start proctoring session via API
        const response = await fetch(`${CONFIG.apiUrl}/proctor/start`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                matric_number: CONFIG.matricNumber,
                exam_id: CONFIG.testId
            })
        });
        
        if (!response.ok) {
            throw new Error(`API error: ${response.status}`);
        }
        
        const data = await response.json();
        
        if (data.status !== 'SUCCESS') {
            throw new Error(data.message || 'Failed to start proctoring session');
        }
        
        proctorSessionId = data.session_id;
        console.log('Proctoring session started:', proctorSessionId);
        
        // Step 3: Connect WebSocket
        connectProctorWebSocket(proctorSessionId);
        updateProctorStatus('OK', 'Monitoring active', 0);
        
    } catch (err) {
        console.error('Proctoring init failed:', err);
        
        let errorMsg = 'Camera access required for exam';
        if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError') {
            errorMsg = 'Camera permission denied. Please allow camera access and refresh.';
        } else if (err.name === 'NotFoundError') {
            errorMsg = 'No camera found. Please connect a webcam.';
        } else if (err.name === 'NotReadableError') {
            errorMsg = 'Camera is in use by another application.';
        }
        
        updateProctorStatus('ERROR', errorMsg, 0);
        showAlert('⚠️ Camera Required', errorMsg + '\n\nYou cannot take this exam without camera access.');
        
        // Stop any partial stream
        if (videoStream) {
            videoStream.getTracks().forEach(t => t.stop());
        }
    }
}

function connectProctorWebSocket(sessionId) {
    // Use wss:// if your page is served over HTTPS, ws:// for HTTP
    const wsProtocol = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
    const wsUrl = `${wsProtocol}//127.0.0.1:8000/proctor/ws/${sessionId}`;
    
    console.log('Connecting to WebSocket:', wsUrl);
    
    try {
        proctorWs = new WebSocket(wsUrl);
    } catch (err) {
        console.error('WebSocket creation failed:', err);
        updateProctorStatus('ERROR', 'Connection failed', 0);
        return;
    }
    
    proctorWs.onopen = () => {
        console.log('Proctoring WebSocket connected');
        startFrameCapture();
    };
    
    proctorWs.onmessage = (event) => {
        try {
            const data = JSON.parse(event.data);
            handleProctorResponse(data);
        } catch (err) {
            console.error('Failed to parse WebSocket message:', err);
        }
    };
    
    proctorWs.onerror = (err) => {
        console.error('WebSocket error:', err);
        updateProctorStatus('ERROR', 'Connection error', 0);
    };
    
    proctorWs.onclose = (event) => {
        console.log('WebSocket closed:', event.code, event.reason);
        if (!isSubmitted) {
            // Attempt to reconnect after 3 seconds
            setTimeout(() => {
                if (!isSubmitted && proctorSessionId) {
                    console.log('Attempting to reconnect...');
                    connectProctorWebSocket(proctorSessionId);
                }
            }, 3000);
        }
    };
}

function startFrameCapture() {
    const video = document.getElementById('proctorVideo');
    
    if (!videoStream) {
        console.error('No video stream available');
        return;
    }
    
    const captureInterval = setInterval(() => {
        if (isSubmitted || !proctorWs || proctorWs.readyState !== WebSocket.OPEN) {
            clearInterval(captureInterval);
            return;
        }
        
        if (!video.videoWidth) return;
        
        try {
            canvas.width = 320;  // Reduced size for better performance
            canvas.height = 240;
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            
            // Compress and send
            const frame = canvas.toDataURL('image/jpeg', 0.5);
            proctorWs.send(JSON.stringify({
                frame: frame,
                timestamp: Date.now()
            }));
        } catch (err) {
            console.error('Frame capture error:', err);
        }
    }, 500); // 2 FPS to reduce load
}

function handleProctorResponse(data) {
    const riskScore = data.risk_score || 0;
    const riskPercent = Math.round(riskScore * 100);
    
    document.getElementById('riskScore').textContent = riskPercent + '%';
    document.getElementById('riskFill').style.width = riskPercent + '%';
    
    let status = data.status || 'OK';
    updateProctorStatus(status, getStatusText(status), riskScore);
    
    if (data.violations && data.violations.length > 0) {
        const violationList = document.getElementById('violationList');
        violationList.innerHTML = '';
        
        data.violations.forEach(v => {
            const div = document.createElement('div');
            div.className = 'violation-item';
            div.textContent = `⚠️ ${v.type}: ${v.message}`;
            violationList.appendChild(div);
            
            if (v.severity === 'CRITICAL' || v.severity === 'HIGH') {
                showAlert('⚠️ ' + v.type, v.message);
            }
        });
        
        if (riskScore >= 0.95 && !isSubmitted) {
            showAlert('🚫 Critical Risk', 'Multiple violations detected. Exam will be submitted.');
            setTimeout(() => submitExam('PROCTOR_VIOLATION'), 3000);
        }
    }
    
    if (data.face_count !== undefined) {
        const panel = document.getElementById('proctorPanel');
        if (data.face_count === 0) {
            panel.classList.add('warning');
        } else if (data.face_count > 1) {
            panel.classList.add('critical');
        } else {
            panel.classList.remove('warning', 'critical');
        }
    }
}

function updateProctorStatus(status, text, riskScore) {
    const dot = document.getElementById('statusDot');
    const statusText = document.getElementById('statusText');
    const panel = document.getElementById('proctorPanel');
    const fill = document.getElementById('riskFill');
    
    statusText.textContent = text;
    
    dot.className = 'status-dot';
    fill.className = 'risk-fill';
    panel.classList.remove('warning', 'critical');
    
    if (status === 'CRITICAL' || riskScore >= 0.85) {
        dot.classList.add('critical');
        fill.classList.add('critical');
        panel.classList.add('critical');
    } else if (status === 'ALERT' || status === 'WARNING' || riskScore >= 0.6) {
        dot.classList.add('warning');
        fill.classList.add('warning');
        panel.classList.add('warning');
    }
}

function getStatusText(status) {
    const texts = {
        'OK': 'Monitoring active',
        'WARNING': 'Attention needed',
        'ALERT': 'Check required',
        'CRITICAL': 'VIOLATION DETECTED',
        'ERROR': 'Connection issue'
    };
    return texts[status] || status;
}

// ================= IMAGE HANDLING =================
function handleImageError(img, qid) {
    console.error('Image failed to load:', img.src);
    img.style.display = 'none';
    const errorDiv = document.getElementById('img_error_' + qid);
    if (errorDiv) errorDiv.style.display = 'block';
}

function enlargeImage(src) {
    const modal = document.getElementById('imageModal');
    const modalImg = document.getElementById('modalImage');
    modal.style.display = "block";
    modalImg.src = src;
}

function closeImageModal() {
    document.getElementById('imageModal').style.display = "none";
}

// ================= ANSWER SAVING =================
function saveAnswer(qid, type) {
    let value;
    if (type === 'multiple') {
        const checked = document.querySelectorAll(`input[name="answers[${qid}][]"]:checked`);
        value = Array.from(checked).map(cb => cb.value);
    } else {
        value = document.querySelector(`input[name="answers[${qid}]"]:checked`)?.value || '';
    }
    
    fetch('save_answer.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            test_id: CONFIG.testId,
            question_id: qid,
            answer: value
        })
    }).catch(err => console.error('Save failed:', err));
}

function saveEssay(qid) {
    const textarea = document.getElementById(`essay_${qid}`);
    if (!textarea) return;
    
    fetch('save_answer.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            test_id: CONFIG.testId,
            question_id: qid,
            answer: textarea.value
        })
    }).catch(err => console.error('Save failed:', err));
}

function updateWordCount(qid) {
    const textarea = document.getElementById(`essay_${qid}`);
    if (!textarea) return;
    
    const words = textarea.value.trim().split(/\s+/).filter(w => w.length > 0).length;
    const counter = document.getElementById(`wordCount${qid}`);
    if (counter) counter.textContent = words;
}

// ================= CHEAT DETECTION =================
function setupCheatDetection() {
    document.addEventListener('click', () => {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen().catch(err => {
                console.log('Fullscreen request failed:', err);
            });
        }
    });
    
    document.addEventListener('fullscreenchange', () => {
        if (!document.fullscreenElement && !isSubmitted) {
            showAlert('Fullscreen Required', 'Please return to fullscreen mode');
        }
    });
    
    document.addEventListener('visibilitychange', () => {
        if (document.hidden && !isSubmitted) {
            logViolation('TAB_SWITCH', 'Tab switching detected');
        }
    });
    
    document.addEventListener('contextmenu', e => {
        e.preventDefault();
        return false;
    });
    
    document.addEventListener('keydown', e => {
        if (e.key === 'F12' || 
            (e.ctrlKey && e.shiftKey && e.key === 'I') ||
            (e.ctrlKey && e.key === 'u')) {
            e.preventDefault();
            return false;
        }
    });
    
    history.pushState(null, null, location.href);
    window.onpopstate = () => {
        history.pushState(null, null, location.href);
    };
}

function logViolation(type, message) {
    fetch('log_violation.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            test_id: CONFIG.testId,
            violation_type: type,
            severity: 'HIGH',
            message: message,
            risk_score: 0.75,
            time_remaining: timeLeft,
            page: CONFIG.currentPage
        })
    }).catch(err => console.error('Violation log failed:', err));
}

// ================= ALERTS =================
function showAlert(title, message) {
    document.getElementById('alertTitle').textContent = title;
    document.getElementById('alertMessage').textContent = message;
    document.getElementById('alertModal').classList.add('active');
}

function dismissAlert() {
    document.getElementById('alertModal').classList.remove('active');
}

// ================= SUBMIT =================
function confirmSubmit() {
    const answered = document.querySelectorAll('input:checked').length + 
                    Array.from(document.querySelectorAll('textarea')).filter(t => t.value.trim().length > 0).length;
    const total = <?php echo $total_questions; ?>;
    
    let msg = `You have answered ${answered} of ${total} questions.\n\nAre you sure you want to submit?`;
    if (answered < total) {
        msg += `\n\n⚠️ ${total - answered} questions are still unanswered!`;
    }
    
    if (confirm(msg)) {
        submitExam('MANUAL');
    }
}

function submitExam(reason) {
    if (isSubmitted) return;
    isSubmitted = true;
    
    if (proctorWs) {
        proctorWs.close();
    }
    if (videoStream) {
        videoStream.getTracks().forEach(t => t.stop());
    }
    
    const storageKey = `exam_timer_${CONFIG.testId}_${CONFIG.matricNumber}`;
    localStorage.removeItem(storageKey);
    localStorage.removeItem(storageKey + '_expiry');
    
    document.getElementById('submissionReason').value = reason;
    document.getElementById('testForm').submit();
}

function showNotification(message, type = 'warning') {
    const existing = document.querySelector('.toast-notification');
    if (existing) existing.remove();
    
    const toast = document.createElement('div');
    toast.className = `toast-notification toast-${type}`;
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => toast.remove(), 5000);
}
</script>

</body>
</html>