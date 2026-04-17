<?php
session_start();
include '../includes/connect.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['approved_id'])) {
    header("Location: submitted_tests.php");
    exit();
}

$approved_id = intval($_GET['approved_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $duration = intval($_POST['duration']);

    $stmt = $conn->prepare("UPDATE approved_tests SET duration = ? WHERE id = ?");
    $stmt->bind_param("ii", $duration, $approved_id);

    if ($stmt->execute()) {
        header("Location: submitted_tests.php?msg=Duration updated!");
        exit();
    } else {
        echo "Error updating duration.";
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Set Duration</title>
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="card p-4">
        <h4>Set Test Duration (Minutes)</h4>

        <form method="POST">
            <div class="mb-3">
                <input type="number" name="duration" class="form-control" required min="1" placeholder="Enter duration in minutes">
            </div>
            <button type="submit" class="btn btn-success">Save</button>
            <a href="submitted_tests.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

</body>
</html>
