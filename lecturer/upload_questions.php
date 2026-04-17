<?php
session_start();
include '../includes/connect.php';

if (!isset($_SESSION['lecturer_id'])) {
    die("Access denied.");
}

if (!isset($_GET['test_id'])) {
    die("No test selected.");
}

$test_id = intval($_GET['test_id']);
$msg = "";

/* Get next question number */
function getNextQuestionNumber($conn, $test_id) {
    $res = $conn->query("SELECT MAX(question_number) AS max_no FROM questions WHERE test_id=$test_id");
    $row = $res->fetch_assoc();
    return ($row['max_no'] ?? 0) + 1;
}

if (isset($_POST['upload'])) {

    if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== 0) {
        $msg = "CSV file upload failed.";
    } else {
        $file = fopen($_FILES['csv_file']['tmp_name'], 'r');
        fgetcsv($file); // skip header

        $qno = getNextQuestionNumber($conn, $test_id);
        $inserted = 0;

        while (($row = fgetcsv($file)) !== false) {
            // CSV columns: question_text, option_a, option_b, option_c, option_d, correct_answers, marks, diagram_filename
            [$question_text, $option_a, $option_b, $option_c, $option_d, $correct, $marks, $diagram] = array_map('trim', $row);

            if ($question_text === '') continue;

            // Handle diagram
            $image_path = null;
            if ($diagram && file_exists($_FILES['diagram_files']['tmp_name'][$diagram])) {
                $upload_dir = "../uploads/questions/";
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

                $filename = time() . '_' . basename($_FILES['diagram_files']['name'][$diagram]);
                $target_file = $upload_dir . $filename;

                if (move_uploaded_file($_FILES['diagram_files']['tmp_name'][$diagram], $target_file)) {
                    $image_path = 'uploads/questions/' . $filename;
                }
            }

            $stmt = $conn->prepare("
                INSERT INTO questions
                (test_id, question_number, question_text, question_type,
                 option_a, option_b, option_c, option_d, correct_answers,
                 marks, image_path)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $type = 'Objective';
            $stmt->bind_param(
                "issssssssis",
                $test_id, $qno, $question_text, $type,
                $option_a, $option_b, $option_c, $option_d, $correct,
                $marks, $image_path
            );

            if ($stmt->execute()) {
                $inserted++;
                $qno++;
            }
        }

        fclose($file);
        $msg = "✅ $inserted questions uploaded successfully!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Bulk Upload Objective Questions</title>
<link href="../assets/css/bootstrap.min.css" rel="stylesheet">
<script src="https://polyfill.io/v3/polyfill.min.js?features=es6"></script>
<script id="MathJax-script" async
 src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js">
</script>
</head>
<body class="bg-dark text-white">

<div class="container mt-5">
    <div class="card bg-secondary p-4">
        <h4>Bulk Upload Objective Questions</h4>

        <?php if($msg): ?>
            <div class="alert alert-info"><?= $msg ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="mb-3">
                <label>CSV File</label>
                <input type="file" name="csv_file" class="form-control" accept=".csv" required>
            </div>

            <div class="mb-3">
                <label>Optional Diagram Files</label>
                <input type="file" name="diagram_files[]" class="form-control" multiple accept="image/*">
                <small class="text-light">Upload all diagram images and reference the filename in the CSV 'diagram_filename' column.</small>
            </div>

            <button type="submit" name="upload" class="btn btn-success w-100">Upload Questions</button>
        </form>

        <a href="add_questions.php?test_id=<?= $test_id ?>" class="btn btn-light w-100 mt-3">← Back to Manual Add</a>
    </div>
</div>
</body>
</html>
