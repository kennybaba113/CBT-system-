<?php
session_start();
include '../includes/connect.php';

$message = "";
$show_password_form = false;

// VERIFY STAFF ID + DOB
if (isset($_POST['verify'])) {
    $staff_id = mysqli_real_escape_string($conn, $_POST['staff_id']);
    $dob = mysqli_real_escape_string($conn, $_POST['dob']);

    $query = "SELECT * FROM lecturers WHERE staff_id=? AND dob=?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $staff_id, $dob);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();

        // Check if password already exists
        if (!empty($row['password'])) {
            $message = "<div class='alert error'>Lecturer has already registered!</div>";
        } else {
            $_SESSION['verified_staff'] = $staff_id;
            $show_password_form = true;
        }
    } else {
        $message = "<div class='alert error'>Invalid Staff ID or Date of Birth</div>";
    }
}

// CREATE PASSWORD
if (isset($_POST['set_password'])) {
    if (!isset($_SESSION['verified_staff'])) {
        header("Location: lecturer_register.php");
        exit();
    }

    $staff_id = $_SESSION['verified_staff'];

    // Check again if password already exists
    $check = $conn->prepare("SELECT password FROM lecturers WHERE staff_id=?");
    $check->bind_param("s", $staff_id);
    $check->execute();
    $res = $check->get_result();
    $row = $res->fetch_assoc();

    if (!empty($row['password'])) {
        $message = "<div class='alert error'>Lecturer has already registered!</div>";
        unset($_SESSION['verified_staff']);
        $show_password_form = false;
    } else {
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];

        if ($password !== $confirm_password) {
            $message = "<div class='alert error'>Passwords do not match!</div>";
            $show_password_form = true;
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $update = "UPDATE lecturers SET password=?, status=1 WHERE staff_id=?";
            $stmt = $conn->prepare($update);
            $stmt->bind_param("ss", $hashed, $staff_id);

            if ($stmt->execute()) {
                unset($_SESSION['verified_staff']);
                $message = "<div class='alert success'>Password created successfully! You may now login.</div>";
                $show_password_form = false;
            } else {
                $message = "<div class='alert error'>Error creating password.</div>";
                $show_password_form = true;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Lecturer Registration</title>

<style>
body {
    background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);
    font-family: 'Poppins', sans-serif;
    height: 100vh;
    margin: 0;
    color: #fff;
    display: flex;
    justify-content: center;
    align-items: center;
}

.container {
    width: 90%;
    max-width: 450px;
    padding: 35px;
    border-radius: 20px;
    background: rgba(255, 255, 255, 0.08);
    backdrop-filter: blur(15px);
    border: 1px solid rgba(255,255,255,0.2);
    box-shadow: 0 0 25px rgba(0,0,0,0.5);
    animation: fadeIn 0.9s ease-in-out;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to   { opacity: 1; transform: translateY(0); }
}

h2 {
    text-align: center;
    font-size: 26px;
    margin-bottom: 25px;
    font-weight: 600;
}

input {
    width: 100%;
    padding: 13px;
    margin-bottom: 20px;
    border-radius: 12px;
    border: 1px solid rgba(255,255,255,0.2);
    background: rgba(255,255,255,0.1);
    color: #fff;
    outline: none;
    font-size: 15px;
}

.password-box { position: relative; }
.toggle-eye {
    position: absolute;
    right: 15px;
    top: 13px;
    cursor: pointer;
    font-size: 18px;
    opacity: 0.8;
}

button {
    width: 100%;
    padding: 13px;
    border-radius: 12px;
    border: none;
    background: linear-gradient(135deg, #007bff, #6610f2);
    color: white;
    font-size: 17px;
    cursor: pointer;
    transition: 0.3s ease;
    font-weight: 500;
}
button:hover {
    transform: scale(1.05);
    background: linear-gradient(135deg, #0056b3, #520dc2);
}

.alert {
    padding: 12px;
    text-align: center;
    border-radius: 10px;
    margin-bottom: 20px;
    font-weight: 500;
}
.alert.success {
    background: rgba(0, 255, 0, 0.15);
    border: 1px solid rgba(0,255,0,0.3);
    color: #00ff00;
}
.alert.error {
    background: rgba(255,0,0,0.15);
    border: 1px solid rgba(255,0,0,0.3);
    color: #ff4d4d;
}
</style>
</head>

<body>
<div class="container">
    <h2>Lecturer Registration</h2>
    <?= $message ?>

    <?php if (!$show_password_form): ?>
    <form method="POST">
        <input type="text" name="staff_id" placeholder="Enter Staff ID" required>
        <input type="date" name="dob" required>
        <button type="submit" name="verify">Verify</button>
    </form>
    <?php endif; ?>

    <?php if ($show_password_form): ?>
    <form method="POST">
        <div class="password-box">
            <input type="password" id="password" name="password" placeholder="Create Password" required>
            <span class="toggle-eye" onclick="togglePassword()">👁️</span>
        </div>

        <div class="password-box">
            <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm Password" required>
            <span class="toggle-eye" onclick="toggleConfirm()">👁️</span>
        </div>

        <button type="submit" name="set_password">Create Password</button>
        
        <p class="text-center mt-3 mb-0">
            Already registered? <a href="login.php" class="text-primary">Login here</a>
        </p>

    </form>
    <?php endif; ?>

</div>

<script>
function togglePassword() {
    const pass = document.getElementById("password");
    pass.type = pass.type === "password" ? "text" : "password";
}

function toggleConfirm() {
    const pass = document.getElementById("confirm_password");
    pass.type = pass.type === "password" ? "text" : "password";
}
</script>

</body>
</html>
