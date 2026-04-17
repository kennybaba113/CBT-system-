<?php
include '../includes/connect.php';

if (isset($_POST['department_id'], $_POST['level'])) {
    $dept_id = intval($_POST['department_id']);
    $level = $_POST['level'];

    $stmt = $conn->prepare("SELECT id, course_code, course_title FROM courses WHERE department_id=? AND level=? ORDER BY course_code ASC");
    $stmt->bind_param("is", $dept_id, $level);
    $stmt->execute();
    $result = $stmt->get_result();

    $courses = [];
    while ($row = $result->fetch_assoc()) $courses[] = $row;

    echo json_encode($courses);
}
