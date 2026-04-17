<?php
session_start();
include '../includes/connect.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

if (isset($_GET['approved_id'])) {

    $approved_id = intval($_GET['approved_id']);

    // Get current value
    $stmt = $conn->prepare("SELECT allow_results FROM approved_tests WHERE id = ?");
    $stmt->bind_param("i", $approved_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    if ($row) {

        $new_value = ($row['allow_results'] == 1) ? 0 : 1;

        $update = $conn->prepare("UPDATE approved_tests SET allow_results = ? WHERE id = ?");
        $update->bind_param("ii", $new_value, $approved_id);
        $update->execute();
        $update->close();
    }
}

header("Location: submitted_tests.php");
exit();
