<?php
session_start();
include '../includes/connect.php';

if (!isset($_GET['id'])) {
    die("No test selected.");
}

$test_id = intval($_GET['id']);

// Fetch current test
$test_stmt = $conn->prepare("SELECT * FROM tests WHERE id=?");
$test_stmt->bind_param("i", $test_id);
$test_stmt->execute();
$test = $test_stmt->get_result()->fetch_assoc();
$test_stmt->close();

if (!$test) die("Test not found.");

// Fetch all departments
$departments_result = $conn->query("SELECT * FROM department ORDER BY department_name ASC");
$departments = [];
while ($d = $departments_result->fetch_assoc()) $departments[] = $d;

// Fetch selected departments for this test
$selected_depts = [];
$dept_stmt = $conn->prepare("SELECT department_id FROM test_departments WHERE test_id=?");
$dept_stmt->bind_param("i", $test_id);
$dept_stmt->execute();
$dept_res = $dept_stmt->get_result();
while ($row = $dept_res->fetch_assoc()) $selected_depts[] = $row['department_id'];
$dept_stmt->close();

// Fetch levels
$levels = [];
$level_res = $conn->query("SELECT * FROM levels ORDER BY level_value ASC");
while ($row = $level_res->fetch_assoc()) $levels[] = $row['level_name'];

// Handle update
// Handle update
if (isset($_POST['update_test'])) {
    $course_code = $_POST['course_code'];
    $course_title = $_POST['course_title'];
    $level = $_POST['level'];
    $semester = $_POST['semester'];
    $duration = $_POST['duration'];
    $max_students = $_POST['max_students'];
    $allow_results = isset($_POST['allow_results']) ? 1 : 0;

    // Update tests table
    $update = $conn->prepare("UPDATE tests SET course_code=?, course_title=?, level=?, semester=?, duration=?, max_students=?, allow_results=? WHERE id=?");
    $update->bind_param("ssssiiii", $course_code, $course_title, $level, $semester, $duration, $max_students, $allow_results, $test_id);
    $update->execute();
    $update->close();

    // Update test_departments
    $conn->query("DELETE FROM test_departments WHERE test_id=$test_id");
    if (!empty($_POST['departments'])) {
        $insert_dept = $conn->prepare("INSERT INTO test_departments (test_id, department_id) VALUES (?, ?)");
        foreach ($_POST['departments'] as $d_id) {
            $insert_dept->bind_param("ii", $test_id, $d_id);
            $insert_dept->execute();
        }
        $insert_dept->close();
    }

    // Redirect to manage_tests.php after update
    header("Location: manage_tests.php");
    exit;
}


// Fetch courses filtered by selected department(s) and level
$course_filter = "";
if (!empty($selected_depts)) {
    $dept_names = [];
    foreach ($selected_depts as $d_id) {
        $row = $conn->query("SELECT department_name FROM department WHERE id=$d_id")->fetch_assoc();
        $dept_names[] = "'" . $conn->real_escape_string($row['department_name']) . "'";
    }
    $course_filter .= " WHERE department IN (" . implode(",", $dept_names) . ")";
    if (!empty($test['level'])) $course_filter .= " AND level='" . $conn->real_escape_string($test['level']) . "'";
}

$courses = [];
$course_res = $conn->query("SELECT course_code, course_title FROM courses $course_filter ORDER BY course_code ASC");
while ($c = $course_res->fetch_assoc()) $courses[] = $c;

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Test</title>
<link href="../assets/css/bootstrap.min.css" rel="stylesheet">
<style>
body {
    margin:0;
    font-family: 'Poppins', sans-serif;
    min-height: 100vh;
    background: url('../assets/img/logo.png') no-repeat center center/cover;
    color: #fff;
}
body::before {
    content:"";
    position: fixed; top:0; left:0; width:100%; height:100%;
    background: rgba(0,0,0,0.7);
    backdrop-filter: blur(10px);
    z-index:0;
}
.container {
    position: relative; z-index:1;
    max-width:900px; margin:80px auto 50px; padding:0 10px;
}
.card {
    background: rgba(255,255,255,0.15);
    backdrop-filter: blur(12px);
    border-radius: 20px;
    box-shadow:0 8px 25px rgba(0,0,0,0.4);
    border:1px solid rgba(255,255,255,0.2);
    margin-bottom:30px;
    color:#fff;
    padding:20px;
}
.form-control, .form-select { border-radius:10px; border:none; background: rgba(255,255,255,0.1); color:black; padding:10px; }
.department-checkboxes { display:flex; flex-wrap:wrap; gap:10px; margin-top:5px; }
.department-checkboxes label { background: black; padding: 5px 10px; border-radius: 5px; cursor: pointer; }
.department-checkboxes input { margin-right:5px; }
.btn-success { background: linear-gradient(135deg,#00c853,#007e33); font-weight:bold; transition:all 0.3s ease; width:100%; }
.btn-success:hover { transform:scale(1.05); background: linear-gradient(135deg,#007e33,#00c853); }
</style>
</head>
<body>
<div class="container">
<div class="card">
<h4>Edit Test</h4>
<?php if(isset($msg)) echo "<div class='alert alert-success'>{$msg}</div>"; ?>

<form method="POST">
<div class="row mb-3">
    <div class="col-md-6">
        <label>Course Code</label>
        <select id="course_code" name="course_code" class="form-select" required>
            <option value="">-- Select Course --</option>
            <?php foreach($courses as $c): ?>
            <option value="<?= $c['course_code'] ?>" data-title="<?= htmlspecialchars($c['course_title']) ?>" 
                <?= $c['course_code']==$test['course_code']?'selected':'' ?>>
                <?= htmlspecialchars($c['course_code']) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-6">
        <label>Course Title</label>
        <input type="text" id="course_title" name="course_title" class="form-control" value="<?= htmlspecialchars($test['course_title']) ?>" required>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-4">
        <label>Level</label>
        <select name="level" class="form-select" required>
            <option value="">-- Select Level --</option>
            <?php foreach($levels as $lvl): ?>
            <option value="<?= $lvl ?>" <?= $lvl==$test['level']?'selected':'' ?>><?= $lvl ?>L</option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4">
        <label>Semester</label>
        <select name="semester" class="form-select" required>
            <option value="First" <?= $test['semester']=='First'?'selected':'' ?>>First</option>
            <option value="Second" <?= $test['semester']=='Second'?'selected':'' ?>>Second</option>
        </select>
    </div>
    <div class="col-md-4">
        <label>Max Students</label>
        <input type="number" name="max_students" class="form-control" value="<?= $test['max_students'] ?>" required>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-6">
        <label>Duration (minutes)</label>
        <input type="number" name="duration" class="form-control" value="<?= $test['duration'] ?>" required>
    </div>
    <div class="col-md-6">
        <div class="form-check mt-4">
            <input class="form-check-input" type="checkbox" name="allow_results" id="allow_results" value="1" <?= $test['allow_results']?'checked':'' ?>>
            <label class="form-check-label" for="allow_results">Allow Students to View Results</label>
        </div>
    </div>
</div>

<div class="mb-3">
<label>Departments</label>
<div class="department-checkboxes">
<?php foreach($departments as $d): ?>
<label>
    <input type="checkbox" name="departments[]" value="<?= $d['id'] ?>" <?= in_array($d['id'],$selected_depts)?'checked':'' ?>>
    <?= htmlspecialchars($d['department_name']) ?>
</label>
<?php endforeach; ?>
</div>
</div>

<button type="submit" name="update_test" class="btn btn-success">Update Test</button>
</form>
</div>
</div>

<script>
document.getElementById('course_code').onchange = function() {
    document.getElementById('course_title').value = this.selectedOptions[0].dataset.title;
};
</script>
</body>
</html>
