<?php
session_start();
include '../includes/connect.php';

if (!isset($_SESSION['matric_number'])) {
    header("Location: login.php");
    exit();
}

$matric_number = $_SESSION['matric_number'];
$tests = [];

// Fetch only results for this student
$query = "
    SELECT r.test_id, r.score, r.status AS submission_status, r.date_taken,
           t.course_title, t.course_code, t.department, t.level, t.semester, t.allow_results
    FROM results r
    INNER JOIN tests t ON r.test_id = t.id
    WHERE r.matric_number = ?
    ORDER BY r.date_taken DESC
";

$stmt = $conn->prepare($query);
$stmt->bind_param("s", $matric_number);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $tests[] = $row;
}

$submitted = isset($_SESSION['submitted']) ? $_SESSION['submitted'] : false;
if ($submitted) unset($_SESSION['submitted']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Test Results</title>
<link href="../assets/css/bootstrap.min.css" rel="stylesheet">
<style>
body {
    background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);
    font-family: 'Poppins', sans-serif;
    min-height: 100vh;
    color: #fff;
    padding: 40px 0;
}

.container {
    width: 95%;
    max-width: 1200px;
}

h3 {
    font-weight: 600;
    margin-bottom: 30px;
    text-align: center;
}

.card {
    backdrop-filter: blur(15px);
    background: rgba(255,255,255,0.08);
    border-radius: 20px;
    box-shadow: 0 0 25px rgba(0,0,0,0.6);
    color: #fff;
    border: 1px solid rgba(255,255,255,0.2);
    padding: 20px;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 0 35px rgba(0,0,0,0.8);
}

.card-title {
    font-weight: bold;
    font-size: 20px;
    margin-bottom: 15px;
}

.card p {
    margin-bottom: 8px;
}

.btn-primary, .btn-secondary {
    border-radius: 10px;
    font-weight: 500;
    transition: 0.3s;
}

.btn-primary {
    background: linear-gradient(135deg, #007bff, #6610f2);
    border: none;
}
.btn-primary:hover {
    background: linear-gradient(135deg, #0056b3, #520dc2);
    transform: scale(1.05);
}

.btn-secondary {
    background: rgba(255,255,255,0.1);
    color: #fff;
    border: none;
}
.btn-secondary:hover {
    background: rgba(255,255,255,0.25);
}

.alert-success {
    backdrop-filter: blur(10px);
    background: rgba(0, 255, 0, 0.1);
    border: 1px solid rgba(0,255,0,0.3);
    color: #00ff00;
    text-align: center;
}

@media (max-width: 768px) {
    .card { padding: 15px; }
    .btn { width: 100%; margin-top: 10px; }
}
</style>
</head>
<body>

<div class="container">
    <h3>My Test Results</h3>

    <?php if(empty($tests)): ?>
        <p class="text-center">No results found yet. Please check back later.</p>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach($tests as $test): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title"><?= htmlspecialchars($test['course_title']); ?></h5>
                            <p><strong>Matric Number:</strong> <?= htmlspecialchars($matric_number); ?></p>
                            <p><strong>Course Code:</strong> <?= htmlspecialchars($test['course_code']); ?></p>
                            <p><strong>Department:</strong> <?= htmlspecialchars($test['department']); ?></p>
                            <p><strong>Level:</strong> <?= htmlspecialchars($test['level']); ?></p>
                            <p><strong>Semester:</strong> <?= htmlspecialchars($test['semester']); ?></p>
                            <p><strong>Status:</strong> <?= ucfirst($test['submission_status']); ?></p>

                            <?php if($test['allow_results'] == 1): ?>
                                <p><strong>Score:</strong> <?= $test['score'] ?></p>
                                <p><strong>Date Taken:</strong> <?= $test['date_taken'] ?></p>
                            <?php else: ?>
                                <p style="color:#ffd700;"><strong>Results not yet available.</strong></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="mt-4 text-center">
        <a href="../student/dashboard.php" class="btn btn-secondary">Return to Dashboard</a>
    </div>
</div>

<script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
