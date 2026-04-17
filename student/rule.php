<?php
session_start();
if (!isset($_SESSION['matric_number'])) {
    header("Location: ../login.php");
    exit();
}

$matric = $_SESSION['matric_number'];
$test_id = isset($_GET['test_id']) ? intval($_GET['test_id']) : 0;
$test_duration_minutes = 30;

if ($test_id > 0) {
    $_SESSION['rules_agreed'][$test_id] = true;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Test Rules & Conditions</title>
<meta http-equiv="refresh" content="3;url=start_test.php?test_id=<?= $test_id ?>">
<style>
body {
    font-family: "Segoe UI", sans-serif;
    background: linear-gradient(135deg, #0b8457, #1abc9c);
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    margin: 0;
    padding: 10px;
}

.card {
    background: #fff;
    padding: 25px;
    border-radius: 20px;
    width: 100%;
    max-width: 500px;
    text-align: center;
    box-shadow: 0 15px 40px rgba(0,0,0,0.2);
}

h2 { color: #0b8457; margin-bottom: 15px; }
p, li { font-size: 14px; color: #555; line-height: 1.5; text-align: left; }

ul { padding-left: 20px; margin-bottom: 20px; }

.spinner {
    border: 4px solid #f3f3f3;
    border-top: 4px solid #0b8457;
    border-radius: 50%;
    width: 40px;
    height: 40px;
    animation: spin 1s linear infinite;
    margin: 20px auto;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.redirect-text {
    color: #0b8457;
    font-weight: bold;
    margin-top: 15px;
}
</style>
</head>
<body>
<div class="card">
    <h2>✅ Rules Accepted</h2>
    <p>Please read the exam rules:</p>
    <ul>
        <li>Your camera will be monitored continuously during the exam.</li>
        <li>Ensure good lighting and face visibility at all times.</li>
        <li>No tab switching or leaving the exam window.</li>
        <li>No phones, books, or other people in view.</li>
        <li>Looking away from screen for too long will trigger alerts.</li>
        <li>Test duration: <strong><?= $test_duration_minutes ?> minutes</strong>.</li>
    </ul>
    <div class="spinner"></div>
    <div class="redirect-text">Starting exam in 3 seconds...</div>
</div>
</body>
</html>