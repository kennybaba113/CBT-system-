<?php
session_start();
include '../includes/connect.php';
include '../includes/page_history.php';

if (!empty($_SESSION['page_history'])) {
    array_pop($_SESSION['page_history']);
}

if (!isset($_GET['test_id'])) {
    die("No test selected.");
}

$test_id = intval($_GET['test_id']);

// Fetch test info
$test = $conn->query("SELECT * FROM tests WHERE id = $test_id")->fetch_assoc();
if (!$test) {
    die("Invalid test selected.");
}

// Total submissions
$total_submissions = $conn->query("
    SELECT COUNT(*) AS total 
    FROM results 
    WHERE test_id = '$test_id'
")->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Test Results</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="../assets/css/bootstrap.min.css" rel="stylesheet">
<style>
body {
    font-family: 'Poppins', sans-serif;
    background: #f0f2f5;
    min-height: 100vh;
    padding-bottom: 50px;
}

/* Card styling */
.card {
    background: rgba(255,255,255,0.9);
    backdrop-filter: blur(8px);
    border-radius: 20px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
}

/* Card header gradient */
.card-header {
    font-weight: bold;
    font-size: 1.1rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 20px;
    background: linear-gradient(90deg, #00e676, #007e33);
    color: #fff;
    border-radius: 20px 20px 0 0;
}

/* Buttons */
.btn-light {
    font-weight: bold;
    transition: all 0.3s ease;
}

.btn-light:hover {
    transform: scale(1.05);
}

/* Table styling */
.table {
    border-radius: 15px;
    overflow: hidden;
    background: #fff;
}

.table th, .table td {
    vertical-align: middle;
    text-align: center;
}

.table-striped tbody tr:nth-of-type(odd) {
    background-color: rgba(0, 200, 83, 0.05);
}

.table-striped tbody tr:nth-of-type(even) {
    background-color: rgba(0, 200, 83, 0.1);
}

/* Department header */
h5.text-primary {
    margin-top: 30px;
    font-size: 1.2rem;
}

/* Responsive */
@media (max-width:768px) {
    .card-header h5 {
        font-size: 1rem;
    }
    .table td, .table th {
        font-size: 0.85rem;
    }
}
</style>
</head>
<body>

<div class="container mt-5 mb-5">
  <div class="card shadow">

    <div class="card-header">
      <h5 class="mb-0">Results for: <?= htmlspecialchars($test['course_title']) ?></h5>
      <div>
        <span class="me-3">Total Students: <?= $total_submissions ?></span>
        <button onclick="window.print()" class="btn btn-light btn-sm me-2">🖨 Print</button>
        <a href="manage_tests.php" class="btn btn-light btn-sm">← Back to Manage Tests</a>
      </div>
    </div>

    <div class="card-body">

<?php
$sql = "
    SELECT 
        r.*,
        s.department
    FROM results r
    JOIN students s ON r.matric_number = s.matric_number
    WHERE r.test_id = '$test_id'
    ORDER BY s.department, r.date_taken DESC
";

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {

    $currentDept = '';
    $sn = 1;

    while ($row = $result->fetch_assoc()) {

        if ($currentDept !== $row['department']) {

            if ($currentDept !== '') {
                echo "</tbody></table></div>";
            }

            $currentDept = $row['department'];
            $sn = 1;

            echo "
            <h5 class='text-primary'>Department: {$currentDept}</h5>

            <div class='table-responsive'>
            <table class='table table-bordered table-striped'>
            <thead class='table-dark'>
              <tr>
                <th>#</th>
                <th>Matric Number</th>
                <th>Score</th>
                <th>Correct</th>
                <th>Total Questions</th>
                <th>Date Taken</th>
                <th>Duration</th>
                <th>Status</th>
                <th>Submitted Via</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
            ";
        }

        echo "
        <tr>
            <td>{$sn}</td>
            <td>{$row['matric_number']}</td>
            <td>{$row['score']}</td>
            <td>" . ($row['correct_answers'] ?? '-') . "</td>
            <td>{$row['total_questions']}</td>
            <td>{$row['date_taken']}</td>
            <td>{$row['duration_used']}</td>
            <td>{$row['status']}</td>
            <td>{$row['submitted_via']}</td>
            <td>
                <a href='view_answers.php?test_id={$row['test_id']}&matric_number={$row['matric_number']}'
                   class='btn btn-sm btn-warning text-white'>
                   View Answers
                </a>
            </td>
        </tr>
        ";

        $sn++;
    }

    echo "</tbody></table></div>";

} else {
    echo "<div class='alert alert-warning'>No results found for this test.</div>";
}
?>

    </div>
  </div>
</div>

<script>
history.pushState(null, null, location.href);
window.onpopstate = function () {
    window.location.href = "<?php echo $prev_page; ?>";
};
</script>

</body>
</html>
