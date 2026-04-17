<?php
session_start();
include '../includes/connect.php';

if (!isset($_SESSION['lecturer_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $lecturer_id  = $_SESSION['lecturer_id'];
    $course_code  = trim($_POST['course_code']);
    $course_title = trim($_POST['course_title']);
    $level        = $_POST['level'];
    $semester     = $_POST['semester'];

    // Departments array (multiple select)
    $departments = $_POST['departments'] ?? [];

    // ==========================
    // INSERT TEST AS DRAFT
    // ==========================
    $sql = "INSERT INTO tests (
                course_code,
                course_title,
                level,
                semester,
                lecturer_id,
                status
            ) VALUES (?, ?, ?, ?, ?, 'draft')";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param(
        "ssssi",
        $course_code,
        $course_title,
        $level,
        $semester,
        $lecturer_id
    );

    if (!$stmt->execute()) {
        die("Execute failed: " . $stmt->error);
    }

    // Get inserted test ID
    $test_id = $stmt->insert_id;
    $stmt->close();

    // ==========================
    // INSERT DEPARTMENTS
    // ==========================
    if (!empty($departments)) {
        $stmt2 = $conn->prepare(
            "INSERT INTO test_departments (test_id, department_id) VALUES (?, ?)"
        );

        if (!$stmt2) {
            die("Department prepare failed: " . $conn->error);
        }

        foreach ($departments as $dept_id) {
            $dept_id = intval($dept_id); // ensure it's a number
            $stmt2->bind_param("ii", $test_id, $dept_id);
            $stmt2->execute();
        }

        $stmt2->close();
    }

    // Redirect to add questions page
    header("Location: add_questions.php?test_id=" . $test_id);
    exit();
}
?>
