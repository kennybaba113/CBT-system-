<?php
session_start();
include '../includes/connect.php';

if (!isset($_SESSION['lecturer_id'], $_GET['test_id'])) {
    header("Location: manage_tests.php");
    exit();
}

$test_id = intval($_GET['test_id']);

$stmt = $conn->prepare("
UPDATE tests 
SET status = 'submitted'
WHERE id = ? AND status = 'draft'
");
$stmt->bind_param("i", $test_id);
$stmt->execute();

header("Location: manage_tests.php");
exit();
