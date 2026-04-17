<?php
session_start();
include '../includes/connect.php';

if (!isset($_SESSION['matric_number'])) { 
    header("Location: login.php"); 
    exit(); 
}

$matric = $_SESSION['matric_number'];

$sql = "SELECT 
            matric_number, 
            full_name, 
            email, 
            department, 
            level, 
            semester 
        FROM students 
        WHERE matric_number = ? 
        LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $matric);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc();

if (!$student) {
    die("Student record not found.");
}

/*
|--------------------------------------------------------------------------
| PROFILE PICTURE LOGIC (MATRIC NUMBER BASED)
|--------------------------------------------------------------------------
| Picture must be named using matric number
| Example: CSC/2022/001 → CSC_2022_001.jpg
*/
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Profile | UNIOSUN CBT</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="../assets/css/bootstrap.min.css" rel="stylesheet">

<style>
body, html {
    margin: 0;
    padding: 0;
    font-family: Arial, sans-serif;
    min-height: 100vh;
    background: url('../assets/img/logo.png') no-repeat center center/cover;
    background-attachment: fixed;
    color: #fff;
}
body::before {
    content: "";
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.65);
    z-index: 0;
}
.container {
    position: relative;
    z-index: 2;
    max-width: 700px;
    margin: 80px auto;
    padding: 20px;
}
.card {
    background: rgba(255,255,255,0.08);
    border: 1px solid rgba(255,255,255,0.12);
    backdrop-filter: blur(12px);
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 0 20px rgba(0,0,0,0.3);
}
.profile-pic {
    text-align: center;
    margin-bottom: 20px;
}
.profile-pic img {
    width: 130px;
    height: 130px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid rgba(255,255,255,0.4);
}
h4 {
    font-weight: 700;
    margin-bottom: 5px;
}
p {
    color: #ddd;
    margin-bottom: 20px;
}
.row-item {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    border-bottom: 1px solid rgba(255,255,255,0.1);
}
.row-item:last-child {
    border-bottom: none;
}
.label {
    color:#ccc;
    font-weight:600;
}
.value {
    color:#fff;
    font-weight:500;
}
.btn {
    font-weight:600;
}
.btn-primary {
    background: #28a745;
    border:none;
}
.btn-outline-secondary {
    border-color:#28a745;
    color:#28a745;
}
.btn-outline-secondary:hover {
    background:#28a745;
    color:#fff;
}
.btn-light {
    color:#222;
}
@media(max-width:768px){
    .container {
        margin: 100px 12px;
        padding:15px;
    }
}
</style>
</head>

<body>

<div class="container">
  <div class="card">

    <!-- PROFILE PICTURE -->
    <div class="profile-pic">
        <img src="<?php echo htmlspecialchars($profilePic); ?>" alt="Profile Picture">
    </div>

    <h4>My Profile</h4>
    <p>Your basic information</p>

    <div class="row-item">
      <div class="label">Full Name</div>
      <div class="value"><?php echo htmlspecialchars($student['full_name']); ?></div>
    </div>

    <div class="row-item">
      <div class="label">Matric No.</div>
      <div class="value"><?php echo htmlspecialchars($student['matric_number']); ?></div>
    </div>

    <div class="row-item">
      <div class="label">Email</div>
      <div class="value"><?php echo htmlspecialchars($student['email']); ?></div>
    </div>

    <div class="row-item">
      <div class="label">Department</div>
      <div class="value"><?php echo htmlspecialchars($student['department']); ?></div>
    </div>

    <div class="row-item">
      <div class="label">Level</div>
      <div class="value"><?php echo htmlspecialchars($student['level']); ?></div>
    </div>

    <div class="row-item">
      <div class="label">Semester</div>
      <div class="value"><?php echo htmlspecialchars($student['semester']); ?></div>
    </div>

    <div style="margin-top:20px; display:flex; gap:10px; flex-wrap:wrap;">
      <a href="change_password.php" class="btn btn-sm btn-primary">Change Password</a>
      <a href="dashboard.php" class="btn btn-sm btn-light">Back to Dashboard</a>
    </div>

  </div>
</div>

</body>
</html>
