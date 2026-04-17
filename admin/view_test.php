<?php 
session_start();
include '../includes/connect.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['test_id'])) {
    die("Invalid Test ID");
}

$test_id = intval($_GET['test_id']);

// Fetch test
$stmt = $conn->prepare("
    SELECT t.*, l.full_name 
    FROM tests t
    JOIN lecturers l ON t.lecturer_id = l.id
    WHERE t.id = ?
");
$stmt->bind_param("i", $test_id);
$stmt->execute();
$test = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch questions
$qstmt = $conn->prepare("
    SELECT * FROM questions
    WHERE test_id = ?
");
$qstmt->bind_param("i", $test_id);
$qstmt->execute();
$questions = $qstmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Test</title>
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .diagram {
            max-width: 100%;
            margin: 10px 0;
            border: 1px solid #ccc;
            border-radius: 6px;
        }
    </style>
</head>
<body class="bg-light">

<div class="container mt-4">

    <h3><?= htmlspecialchars($test['course_code']); ?> - 
        <?= htmlspecialchars($test['course_title']); ?>
    </h3>

    <p><strong>Lecturer:</strong> <?= htmlspecialchars($test['full_name']); ?></p>
    <p><strong>Level:</strong> <?= htmlspecialchars($test['level']); ?></p>
    <p><strong>Semester:</strong> <?= htmlspecialchars($test['semester']); ?></p>

    <hr>

    <h4>Questions</h4>

    <?php $counter = 1; while($q = $questions->fetch_assoc()): ?>
        <div class="card mb-3">
            <div class="card-body">
                <strong>Question <?= $counter++; ?>:</strong>
                <p><?= htmlspecialchars($q['question_text']); ?></p>

                <!-- Display diagram if exists -->
                <?php if (!empty($q['diagram'])): ?>
                    <img src="../uploads/<?= htmlspecialchars($q['diagram']); ?>" class="diagram" alt="Diagram">
                <?php endif; ?>

                <ul>
                    <li>A. <?= htmlspecialchars($q['option_a']); ?></li>
                    <li>B. <?= htmlspecialchars($q['option_b']); ?></li>
                    <li>C. <?= htmlspecialchars($q['option_c']); ?></li>
                    <li>D. <?= htmlspecialchars($q['option_d']); ?></li>
                </ul>

                <!-- Correct answer removed for admin view -->
            </div>
        </div>
    <?php endwhile; ?>

    <a href="submitted_tests.php" class="btn btn-secondary">
        ← Back
    </a>

</div>

</body>
</html>
