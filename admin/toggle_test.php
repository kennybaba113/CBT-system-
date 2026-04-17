<?php
session_start();
include '../includes/connect.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

if (isset($_GET['approved_id'])) {

    $approved_id = intval($_GET['approved_id']);

    // Get current is_active value
    $stmt = $conn->prepare("SELECT is_active FROM approved_tests WHERE id = ?");
    $stmt->bind_param("i", $approved_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    if ($row) {

        // Toggle (0 → 1 OR 1 → 0)
        $new_status = ($row['is_active'] == 1) ? 0 : 1;

        $update = $conn->prepare("UPDATE approved_tests SET is_active = ? WHERE id = ?");
        $update->bind_param("ii", $new_status, $approved_id);

        if ($update->execute()) {

            $message = $new_status 
                ? "Test activated successfully!" 
                : "Test deactivated successfully!";

            header("Location: submitted_tests.php?msg=" . urlencode($message));
            exit();

        } else {
            echo "Update failed: " . $update->error;
        }

        $update->close();

    } else {
        header("Location: submitted_tests.php?msg=Test not found!");
        exit();
    }

} else {
    header("Location: submitted_tests.php?msg=Invalid request!");
    exit();
}
