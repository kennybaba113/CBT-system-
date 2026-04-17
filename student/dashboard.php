<?php
session_start();
include '../includes/connect.php';

if (!isset($_SESSION['matric_number'])) {
    header("Location: login.php");
    exit();
}

$matric_number = $_SESSION['matric_number'];

/* ================= FETCH STUDENT ================= */
$student_sql = "SELECT * FROM students WHERE matric_number = ? LIMIT 1";
$stmt = $conn->prepare($student_sql);
$stmt->bind_param("s", $matric_number);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    die("Student record not found.");
}

$student_department = $student['department'];
$student_level      = $student['level'];
$student_semester   = $student['semester'];

/* ================= PROFILE PICTURE (MATRIC BASED) ================= */
$matricSafe = preg_replace('/[^A-Za-z0-9]/', '_', $student['matric_number']);

$possibleImages = [
    "../uploads/students/{$matricSafe}.jpg",
    "../uploads/students/{$matricSafe}.jpeg",
    "../uploads/students/{$matricSafe}.png"
];

$profilePic = "../assets/img/default-avatar.png";

foreach ($possibleImages as $img) {
    if (file_exists($img)) {
        $profilePic = $img;
        break;
    }
}

/* ================= FETCH ACTIVE TESTS FROM APPROVED TESTS ================= */
// ✅ FIXED: Use approved_tests directly, select at.test_id for links
$test_sql = "SELECT at.test_id, at.course_code, at.course_title, at.level, 
                    at.semester, at.duration, at.departments, at.lecturers
             FROM approved_tests at
             WHERE at.departments LIKE ?
             AND at.level = ?
             AND at.semester = ?
             AND at.is_active = 1
             ORDER BY at.id DESC";

// Use % wildcard for LIKE search in departments column
$dept_search = "%{$student_department}%";

$stmt = $conn->prepare($test_sql);
$stmt->bind_param("sss", $dept_search, $student_level, $student_semester);
$stmt->execute();
$tests = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Dashboard | UNIOSUN CBT</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="../assets/css/bootstrap.min.css" rel="stylesheet">
<link rel="icon" type="image/png" href="../assets/img/logo.png">

<style>
body, html {
    margin:0;
    padding:0;
    font-family: Arial, sans-serif;
    min-height:100vh;
    background: url('../assets/img/logo.png') no-repeat center center/cover;
    background-attachment: fixed;
    color:#fff;
}
body::before {
    content:"";
    position:fixed;
    inset:0;
    background: rgba(0,0,0,0.65);
    z-index:0;
}
.navbar-custom {
    background: rgba(0,0,0,0.6);
    backdrop-filter: blur(10px);
    padding:10px 20px;
    position:fixed;
    top:0;
    width:100%;
    z-index:9999;
}
.dashboard-container {
    position:relative;
    z-index:2;
    width:95%;
    max-width:1100px;
    margin:auto;
    padding-top:110px;
}
.header-card {
    background: rgba(255,255,255,0.08);
    border:1px solid rgba(255,255,255,0.12);
    backdrop-filter: blur(12px);
    border-radius:15px;
    padding:25px;
    margin-bottom:30px;
    box-shadow:0 0 20px rgba(0,0,0,0.3);
}
.test-card {
    background: rgba(255,255,255,0.06);
    border-radius:15px;
    padding:20px;
    transition:.3s;
    height:100%;
}
.test-card:hover {
    transform: translateY(-5px);
    background: rgba(255,255,255,0.10);
}
.btn-start {
    background: linear-gradient(90deg,#28a745,#218838);
    border:none;
    color:white;
    border-radius:8px;
}
.no-tests {
    text-align:center;
    margin-top:50px;
}
.no-tests img {
    width:120px;
    opacity:0.8;
}
</style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-dark navbar-custom">
  <div class="container-fluid">
    <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
      <span class="navbar-toggler-icon"></span>
    </button>
    <h5 class="ms-3 mb-0">📘 UNIOSUN CBT Portal</h5>
  </div>
</nav>

<!-- SIDEBAR -->
<div class="offcanvas offcanvas-start text-bg-dark" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title">Student Menu</h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body">

    <!-- SIDEBAR PROFILE -->
    <div class="text-center mb-3">
      <img src="<?php echo htmlspecialchars($profilePic); ?>"
           style="width:70px;height:70px;border-radius:50%;object-fit:cover;border:2px solid #fff;">
      <p class="mt-2 fw-semibold mb-0">
        <?php echo htmlspecialchars($student['full_name']); ?>
      </p>
    </div>

    <ul class="navbar-nav">
      <li class="nav-item"><a class="nav-link" href="dashboard.php">🏠 Dashboard</a></li>
      <li class="nav-item"><a class="nav-link" href="profile.php">👤 Profile</a></li>
      <li class="nav-item"><a class="nav-link" href="change_password.php">🔑 Change Password</a></li>
      <li class="nav-item"><a class="nav-link text-danger" href="logout.php">🚪 Logout</a></li>
    </ul>
  </div>
</div>

<!-- MAIN CONTENT -->
<section class="dashboard-container">

  <!-- HEADER WITH PICTURE -->
  <div class="header-card">
    <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;justify-content:center;">
      <img src="<?php echo htmlspecialchars($profilePic); ?>"
           style="width:90px;height:90px;border-radius:50%;object-fit:cover;border:3px solid rgba(255,255,255,0.4);">
      <div>
        <h3 class="mb-1">Welcome, <?php echo htmlspecialchars($student['full_name']); ?> 👋</h3>
        <p class="mb-0">
          <b>Department:</b> <?php echo htmlspecialchars($student_department); ?> |
          <b>Level:</b> <?php echo htmlspecialchars($student_level); ?> |
          <b>Semester:</b> <?php echo htmlspecialchars($student_semester); ?>
        </p>
      </div>
    </div>
  </div>

    <!-- TESTS -->
  <?php if ($tests->num_rows > 0): ?>
    <div class="row g-4">
      <?php while($test = $tests->fetch_assoc()): ?>
        <div class="col-md-4 col-sm-6">
          <div class="test-card" style="border: 1px solid rgba(255,255,255,0.1); padding: 20px; border-radius: 15px;">
            <h5 style="margin-bottom: 15px;"><?php echo htmlspecialchars($test['course_title']); ?></h5>
            <p style="margin-bottom: 8px;"><b>Code:</b> <?php echo htmlspecialchars($test['course_code']); ?></p>
            <p style="margin-bottom: 15px;"><b>Duration:</b> <?php echo htmlspecialchars($test['duration'] ?? '30'); ?> mins</p>
            
            <!-- FIXED BUTTON -->
            <a href="rule.php?test_id=<?php echo intval($test['test_id']); ?>" 
               style="display: block; background: linear-gradient(90deg,#28a745,#218838); color: white; text-align: center; padding: 12px; border-radius: 8px; text-decoration: none; font-weight: bold;">
              🎯 Start Test
            </a>
          </div>
        </div>
      <?php endwhile; ?>
    </div>
  <?php else: ?>
    <div class="no-tests">
      <img src="../assets/img/logo.png">
      <p>No active tests available for your department and level.</p>
    </div>
  <?php endif; ?>

</section>

<script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
