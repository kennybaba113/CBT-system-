<?php
session_start();

if (!isset($_SESSION['lecturer_id'])) {
    die("Access denied");
}

if (!isset($_GET['test_id'])) {
    die("No test selected");
}

$test_id = intval($_GET['test_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Select Question Entry Method</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="../assets/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
    background: #0b5139;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-family: 'Poppins', sans-serif;
}
.card {
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 30px;
    max-width: 500px;
    width: 100%;
    text-align: center;
}
.btn-option {
    padding: 15px;
    font-size: 1.1rem;
    margin-bottom: 15px;
    border-radius: 12px;
    font-weight: bold;
}
</style>
</head>

<body>

<div class="card shadow-lg">
    <h3 class="mb-4">How do you want to add questions?</h3>

    <a href="add_questions.php?test_id=<?= $test_id ?>" 
       class="btn btn-success btn-option w-100">
        ✍️ Add Questions Manually
    </a>

    <a href="upload_questions.php?test_id=<?= $test_id ?>" 
       class="btn btn-warning btn-option w-100">
        📤 Upload Questions (CSV / Excel)
    </a>

    <hr class="my-4">

    <p class="text-light">
        You can use manual entry for small edits  
        and bulk upload for many questions.
    </p>
</div>

</body>
</html>
