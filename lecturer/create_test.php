<?php
include '../includes/connect.php';
session_start();

// Redirect if not logged in
if (!isset($_SESSION['lecturer_id'])) {
    header("Location: login.php");
    exit();
}

$lecturer_id = $_SESSION['lecturer_id'];

// Fetch lecturer info
$sql = $conn->prepare("SELECT * FROM lecturers WHERE id = ?");
$sql->bind_param("i", $lecturer_id);
$sql->execute();
$lecturer = $sql->get_result()->fetch_assoc();
$lecturer_name = $lecturer['full_name'];
$department = $lecturer['department'];

// Get lecturer profile picture
$staffSafe = preg_replace('/[^A-Za-z0-9_-]/', '_', $lecturer['staff_id']);
$uploadDir = "../uploads/lecturer/";
$profilePic = "../assets/img/default-avatar.png"; // default avatar

$possibleFiles = glob($uploadDir . $staffSafe . ".{jpg,jpeg,png,gif}", GLOB_BRACE);
if (!empty($possibleFiles)) {
    $profilePic = $possibleFiles[0];
}

// Fetch courses for lecturer
$courses = [];
$course_query = $conn->prepare("SELECT course_code, course_title FROM courses WHERE department = ? ORDER BY course_code ASC");
$course_query->bind_param("s", $department);
$course_query->execute();
$course_result = $course_query->get_result();
while ($row = $course_result->fetch_assoc()) $courses[] = $row;

// Fetch levels
$levels = [];
$level_res = $conn->query("SELECT level_name FROM levels ORDER BY level_name ASC");
while ($row = $level_res->fetch_assoc()) $levels[] = $row['level_name'];

// Fetch all departments
$departmentList = [];
$dept_res = $conn->query("SELECT id, department_name FROM department ORDER BY department_name ASC");
while ($d = $dept_res->fetch_assoc()) $departmentList[] = $d;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Create Test | UNIOSUN CBT</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="../assets/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link rel="icon" type="image/png" href="../assets/img/logo.png">
<style>
/* Body and background */
body {
    margin: 0;
    font-family: 'Poppins', sans-serif;
    min-height: 100vh;
    color: #fff;

    background:
        linear-gradient(rgba(0,0,0,0.75), rgba(0,0,0,0.75)),
        url('../assets/img/logo.png') no-repeat center center;

    background-size: cover;
    background-attachment: fixed;
}


/* Navbar */
.navbar {
    background-color: #0b5139 !important;
}
.navbar-brand {
    font-weight: 600;
    letter-spacing: 1px;
    font-size: 1rem;
    color: #fff !important;
}
.offcanvas {
    background-color: rgba(11,81,57,0.95);
}
.offcanvas a {
    color: #fff !important;
    font-size: 1rem;
    padding: 10px;
    display: block;
    border-radius: 8px;
    transition: 0.3s;
}
.offcanvas a:hover {
    background-color: #11694f;
}

/* Welcome section */
.welcome {
    text-align: center;
    margin-top: 120px;
    animation: fadeInDown 1s ease;
}
.welcome img {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #00e676;
    margin-bottom: 10px;
}
@keyframes fadeInDown {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Card Form */
.card {
    background: rgba(255,255,255,0.15);
    backdrop-filter: blur(12px);
    color: #fff;
    border: none;
    border-radius: 15px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.4);
    margin: 30px auto;
    max-width: 900px;
    padding: 20px;
}
.card h5 { font-weight: 600; margin-bottom: 15px; }
.form-label { font-weight: 500; }

/* Inputs & selects */
.form-control, .form-select {
    border-radius: 10px;
    padding: 10px 12px;
    background: white;
    border: 1px solid rgba(255,255,255,0.2);
    color:black;
}
.form-control:focus, .form-select:focus {
    border-color: #00e676;
    box-shadow: 0 0 8px #00e676;
    background: white;
    color:black;
}
.form-select option {
    background: white;
    color:black;
}

/* Buttons */
.btn-success {
    background: linear-gradient(135deg, #00c853, #007e33);
    color: #fff;
    border: none;
    width: 100%;
    border-radius: 12px;
    padding: 10px;
    font-weight: bold;
    transition: 0.3s;
}
.btn-success:hover { background: linear-gradient(135deg,#007e33,#00c853); }

/* Department selection */
#toggleDepartment {
    width: 100%;
    border: none;
    padding: 12px 15px;
    background: white;
    color: black;
    border-radius: 12px;
    text-align: left;
    font-weight: 500;
    cursor: pointer;
    transition: 0.3s;
}
#toggleDepartment:hover { background: #00e676; color:#111; }

.department-checkboxes {
    display: none;
    margin-top: 10px;
    padding: 15px;
    background: rgba(0,0,0,0.6);
    border-radius: 12px;
    max-height: 200px;
    overflow-y: auto;
}
.department-checkboxes label { display: inline-block; margin:5px 10px 5px 0; }
.department-checkboxes input[type="checkbox"] { display:none; }
.department-checkboxes input[type="checkbox"] + span {
    display:inline-block;
    padding: 8px 15px;
    border-radius: 20px;
    border:1px solid #00e676;
    cursor:pointer;
    transition:0.3s;
    color:#fff;
    background: rgba(0,0,0,0.5);
}
.department-checkboxes input[type="checkbox"]:checked + span {
    background:#00e676;
    color:#111;
    border-color:#00e676;
}

/* Responsive */
@media (max-width:768px) {
    .welcome { margin-top: 80px; }
    .card { width: 95%; padding:15px; }
}

</style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-dark fixed-top">
    <div class="container-fluid">
        <button class="navbar-toggler order-1" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasDarkNavbar" aria-controls="offcanvasDarkNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>
        <a class="navbar-brand ms-auto" href="#">
            <img src="../assets/img/logo.png" width="40" class="me-2" alt="logo">
            UNIOSUN CBT
        </a>

        <div class="offcanvas offcanvas-start text-bg-dark" tabindex="-1" id="offcanvasDarkNavbar">
            <div class="offcanvas-header">
                <h5 class="offcanvas-title">Lecturer Menu</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
            </div>
            <div class="offcanvas-body">
                <ul class="navbar-nav">
                    <li class="nav-item"><a href="dashboard.php" class="nav-link">🏠 Dashboard</a></li>
                    <li class="nav-item"><a href="create_test.php" class="nav-link">📝 Create Test</a></li>
                    <li class="nav-item"><a href="manage_tests.php" class="nav-link">📝 Manage Test</a></li>
                    <li class="nav-item"><a href="profile.php" class="nav-link">👤 Profile</a></li>
                    <li class="nav-item"><a class="nav-link text-danger" href="logout.php">🚪 Logout</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<!-- Welcome Section -->
<div class="container1 welcome">
    <img src="<?= htmlspecialchars($profilePic); ?>" alt="Profile Picture" style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:2px solid #00e676;margin-bottom:10px;">
    <h1>Welcome, <?= htmlspecialchars($lecturer_name); ?> 👋</h1>
    <p class="lead mt-2">Create CBT tests and manage your courses.</p>
</div>

<!-- Create Test Form -->
<div class="container">
    <div class="card">
        <form action="save_test.php" method="POST">
            <input type="hidden" name="status" value="draft">
        <input type="hidden" name="created_by" value="<?= $lecturer_id ?>">


    <!-- NEW: enforce admin-controlled lifecycle -->
    <input type="hidden" name="status" value="draft">
    <input type="hidden" name="created_by" value="<?= $lecturer_id ?>">

    <div class="row mb-3">
        <div class="col-md-6">
            <label class="form-label">Course Code</label>
            <select name="course_code" id="course_code" class="form-select" required>
                <option value="">-- Select Course Code --</option>
                <?php foreach ($courses as $course): ?>
                <option value="<?= $course['course_code'] ?>" data-title="<?= htmlspecialchars($course['course_title']) ?>">
                    <?= htmlspecialchars($course['course_code']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>

                <div class="col-md-6">
                    <label class="form-label">Course Title</label>
                    <input type="text" id="course_title" name="course_title" class="form-control" required>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-4">
                    <label class="form-label">Level</label>
                    <select name="level" class="form-select" required>
                        <option value="">-- Select Level --</option>
                        <?php foreach ($levels as $lvl): ?>
                        <option value="<?= $lvl ?>"><?= $lvl ?>L</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Semester</label>
                    <select name="semester" class="form-select" required>
                        <option value="First">First Semester</option>
                        <option value="Second">Second Semester</option>
                    </select>
                </div>
                
            </div>

            

            <div class="mb-3">
                <label class="form-label">Department(s)</label>
                <button type="button" id="toggleDepartment">Select Department(s)</button>
                <div class="department-checkboxes">
                    <?php foreach ($departmentList as $d): ?>
                    <label>
                        <input type="checkbox" name="departments[]" value="<?= $d['id'] ?>">
                        <span><?= htmlspecialchars($d['department_name']) ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <button type="submit" class="btn btn-success mt-3">Create Test</button>
        </form>
    </div>
</div>

<script src="../assets/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('course_code').onchange = function() {
    document.getElementById('course_title').value = this.selectedOptions[0].dataset.title;
};
document.getElementById('toggleDepartment').onclick = function() {
    document.querySelector('.department-checkboxes').classList.toggle('d-block');
};
</script>
</body>
</html>
