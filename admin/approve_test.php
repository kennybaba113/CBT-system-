<?php 
session_start();
include '../includes/connect.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// -----------------------
// Handle Actions (Approve / Other Updates)
// -----------------------
if (isset($_GET['action'], $_GET['test_lecturer_id'])) {
    $tl_id = intval($_GET['test_lecturer_id']);
    $action = $_GET['action'];

    if ($action === 'approve') {
        // 1️⃣ Update test_lecturers status
        $stmt = $conn->prepare("UPDATE test_lecturers SET status='approved' WHERE id=?");
        $stmt->bind_param("i", $tl_id);
        $stmt->execute();
        $stmt->close();

        // 2️⃣ Fetch test info
        $stmt = $conn->prepare("
            SELECT tl.test_id, t.course_code, t.course_title, t.level, t.semester
            FROM test_lecturers tl
            JOIN tests t ON tl.test_id = t.id
            WHERE tl.id = ?
        ");
        $stmt->bind_param("i", $tl_id);
        $stmt->execute();
        $test_info = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $test_id = $test_info['test_id'];
        $course_code = $test_info['course_code'];
        $course_title = $test_info['course_title'];
        $level = $test_info['level'];
        $semester = $test_info['semester'];

        // 3️⃣ Get departments
        $dept_stmt = $conn->prepare("
            SELECT d.department_name 
            FROM test_departments td 
            JOIN department d ON td.department_id = d.id 
            WHERE td.test_id = ?
        ");
        $dept_stmt->bind_param("i", $test_id);
        $dept_stmt->execute();
        $dept_res = $dept_stmt->get_result();
        $departments = [];
        while ($d = $dept_res->fetch_assoc()) $departments[] = $d['department_name'];
        $dept_stmt->close();
        $departments_str = implode(", ", $departments);

        // 4️⃣ Get all lecturers for this test
        $lect_stmt = $conn->prepare("
            SELECT l.full_name 
            FROM test_lecturers tl
            JOIN lecturers l ON tl.lecturer_id = l.id
            WHERE tl.test_id=? AND tl.status='approved'
        ");
        $lect_stmt->bind_param("i", $test_id);
        $lect_stmt->execute();
        $lect_res = $lect_stmt->get_result();
        $lecturers = [];
        while ($l = $lect_res->fetch_assoc()) $lecturers[] = $l['full_name'];
        $lect_stmt->close();
        $lecturers_str = implode(", ", $lecturers);

        // 5️⃣ Insert into approved_tests (if not already inserted)
        $check_stmt = $conn->prepare("SELECT id FROM approved_tests WHERE test_id=?");
        $check_stmt->bind_param("i", $test_id);
        $check_stmt->execute();
        $check_res = $check_stmt->get_result();
        if ($check_res->num_rows === 0) {
            $insert_stmt = $conn->prepare("
                INSERT INTO approved_tests (test_id, course_code, course_title, level, semester, departments, lecturers)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $insert_stmt->bind_param("issssss", $test_id, $course_code, $course_title, $level, $semester, $departments_str, $lecturers_str);
            $insert_stmt->execute();
            $insert_stmt->close();
        }
        $check_stmt->close();

        header("Location: approve_test.php?msg=Test approved successfully!");
        exit();
    }

    // Existing actions
    switch ($action) {
        case 'activate':
            $stmt = $conn->prepare("UPDATE test_lecturers SET is_active = 1 WHERE id = ?");
            $stmt->bind_param("i", $tl_id);
            $stmt->execute();
            $stmt->close();
            break;

        case 'deactivate':
            $stmt = $conn->prepare("UPDATE test_lecturers SET is_active = 0 WHERE id = ?");
            $stmt->bind_param("i", $tl_id);
            $stmt->execute();
            $stmt->close();
            break;

        case 'toggle_results':
            $allow = ($_GET['value'] === 'enable') ? 1 : 0;
            $stmt = $conn->prepare("UPDATE test_lecturers SET allow_results = ? WHERE id = ?");
            $stmt->bind_param("ii", $allow, $tl_id);
            $stmt->execute();
            $stmt->close();
            break;

        case 'set_timer':
            if (isset($_GET['duration'])) {
                $duration = intval($_GET['duration']);
                $stmt = $conn->prepare("UPDATE test_lecturers SET duration = ? WHERE id = ?");
                $stmt->bind_param("ii", $duration, $tl_id);
                $stmt->execute();
                $stmt->close();
            }
            break;
    }

    // Redirect to avoid GET resubmission
    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}

// -----------------------
// Fetch approved tests
// -----------------------
$tests_sql = "
SELECT tl.*, t.course_code, t.course_title, t.level, t.semester, 
       l.full_name AS lecturer_name
FROM test_lecturers tl
JOIN tests t ON tl.test_id = t.id
JOIN lecturers l ON tl.lecturer_id = l.id
WHERE tl.status = 'approved'
ORDER BY tl.id DESC
";
$tests_result = $conn->query($tests_sql);
?>
