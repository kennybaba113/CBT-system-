<?php
session_start();
include('../includes/connect.php');

// Fetch departments from database
$department_list = [];
$dept_query = "SELECT department_name FROM department ORDER BY department_name ASC";
$dept_result = mysqli_query($conn, $dept_query);
while ($row = mysqli_fetch_assoc($dept_result)) {
    $department_list[] = $row['department_name'];
}

// Fetch levels manually
$level_list = ['100','200','300','400','500','600'];

$error = "";
$success = "";

// Step 1: Verify Matric Number + Date of Birth
if (isset($_POST['verify'])) {
    $matric_number = trim($_POST['matric_number']);
    $dob = trim($_POST['date_of_birth']);

    $stmt = $conn->prepare("SELECT * FROM students WHERE matric_number=? AND date_of_birth=?");
    $stmt->bind_param("ss", $matric_number, $dob);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $_SESSION['matric_number'] = $matric_number;
        $success = "Verification successful! Please create your password.";
    } else {
        $error = "Matric number and date of birth do not match our records.";
    }
}

// Step 2: Set Password
if (isset($_POST['set_password'])) {
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $matric_number = $_SESSION['matric_number'];

    if ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE students SET password=? WHERE matric_number=?");
        $stmt->bind_param("ss", $hashed_password, $matric_number);

        if ($stmt->execute()) {
            $success = "Password set successfully! You can now log in.";
            session_unset(); // clear session
        } else {
            $error = "Error updating password. Try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Registration</title>
<link href="../assets/css/bootstrap.min.css" rel="stylesheet">
<style>
body, html { height: 100%; margin: 0; font-family: "Poppins", sans-serif; }
.background { background: url('../assets/img/logo.png') no-repeat center center/cover; min-height: 100vh; display: flex; justify-content: center; align-items: center; position: relative; overflow: hidden; }
.background::before { content: ""; position: absolute; inset: 0; background: rgba(0,0,0,0.6); z-index:0; }
.container { position: relative; z-index:1; max-width: 420px; width: 90%; }
.card { background: #fff; border-radius: 15px; box-shadow: 0 8px 20px rgba(0,0,0,0.2); animation: fadeIn 0.8s ease-in-out; }
@keyframes fadeIn { from {opacity:0; transform:translateY(20px);} to {opacity:1; transform:translateY(0);} }
.card-header { background-color:#007bff; color:#fff; text-align:center; border-radius:15px 15px 0 0; padding:15px; }
.btn-primary { background-color:#007bff; border:none; width:100%; padding:12px; font-weight:500; }
.btn-primary:hover { background-color:#0056b3; }
.alert { font-size: 14px; }
</style>
</head>
<body>

<section class="background">
<div class="container">
<div class="card p-3">
    <div class="card-header">
        <h4>Student Registration</h4>
    </div>
    <div class="card-body">
        <?php if($error) echo "<div class='alert alert-danger'>$error</div>"; ?>
        <?php if($success) echo "<div class='alert alert-success'>$success</div>"; ?>

        <?php if(!isset($_SESSION['matric_number'])): ?>
        <!-- Step 1: Verify Matric + DOB -->
        <form method="POST">
            <div class="mb-3">
                <label>Matric Number</label>
                <input type="text" name="matric_number" class="form-control" required>
            </div>

            <div class="mb-3">
                <label>Date of Birth</label>
                <input type="date" name="date_of_birth" class="form-control" required>
            </div>

            <button type="submit" name="verify" class="btn btn-primary">Verify</button>
        </form>
        <?php else: ?>
        <!-- Step 2: Set Password -->
        <form method="POST">
            <div class="mb-3">
                <label>New Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control" required>
            </div>
            <button type="submit" name="set_password" class="btn btn-primary">Set Password</button>
        </form>
        <?php endif; ?>

        <p class="text-center mt-3 mb-0">
            Already registered? <a href="login.php" class="text-primary">Login here</a>
        </p>

    </div>
</div>
</div>
</section>

<script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
