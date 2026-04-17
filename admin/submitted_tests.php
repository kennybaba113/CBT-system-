<?php
session_start();
include '../includes/connect.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

/* =========================
   HANDLE APPROVE / REJECT
========================= */

// REJECT with reason
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_test_id'], $_POST['rejection_reason'])) {
    $test_id = intval($_POST['reject_test_id']);
    $reason = trim($_POST['rejection_reason']);

    $stmt = $conn->prepare("
        UPDATE tests
        SET status='rejected',
            rejected_at = NOW(),
            rejected_by = ?,
            rejection_reason = ?
        WHERE id = ?
    ");
    $stmt->bind_param("isi", $_SESSION['admin_id'], $reason, $test_id);
    $stmt->execute();
    $stmt->close();

    header("Location: submitted_tests.php");
    exit();
}

// APPROVE
if (isset($_GET['action'], $_GET['test_id']) && $_GET['action'] === 'approve') {
    $test_id = intval($_GET['test_id']);

    // Update test status
    $stmt = $conn->prepare("
        UPDATE tests 
        SET status='approved',
            approved_at=NOW(),
            approved_by=?
        WHERE id=?
    ");
    $stmt->bind_param("ii", $_SESSION['admin_id'], $test_id);
    $stmt->execute();
    $stmt->close();

    // Fetch test info
    $test_stmt = $conn->prepare("SELECT * FROM tests WHERE id=?");
    $test_stmt->bind_param("i", $test_id);
    $test_stmt->execute();
    $test = $test_stmt->get_result()->fetch_assoc();
    $test_stmt->close();

    // Fetch departments
    $departments = [];
    $dept_stmt = $conn->prepare("
        SELECT d.department_name 
        FROM test_departments td 
        JOIN department d ON td.department_id = d.id
        WHERE td.test_id = ?
    ");
    $dept_stmt->bind_param("i", $test_id);
    $dept_stmt->execute();
    $dept_res = $dept_stmt->get_result();
    while ($d = $dept_res->fetch_assoc()) {
        $departments[] = $d['department_name'];
    }
    $dept_stmt->close();
    $dept_list = implode(", ", $departments);

    // Fetch lecturer
    $lec_stmt = $conn->prepare("SELECT full_name FROM lecturers WHERE id=?");
    $lec_stmt->bind_param("i", $test['lecturer_id']);
    $lec_stmt->execute();
    $lecturer = $lec_stmt->get_result()->fetch_assoc();
    $lec_stmt->close();
    $lec_name = $lecturer['full_name'];

    // Insert into approved_tests
    $insert_stmt = $conn->prepare("
        INSERT INTO approved_tests
        (test_id, course_code, course_title, level, semester, departments, lecturers)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $insert_stmt->bind_param(
        "issssss",
        $test_id,
        $test['course_code'],
        $test['course_title'],
        $test['level'],
        $test['semester'],
        $dept_list,
        $lec_name
    );
    $insert_stmt->execute();
    $insert_stmt->close();

    header("Location: submitted_tests.php");
    exit();
}

/* =========================
   FETCH SUBMITTED TESTS
========================= */
$tests_sql = "
SELECT t.*, l.full_name AS lecturer_name
FROM tests t
JOIN lecturers l ON t.lecturer_id = l.id
WHERE t.status = 'submitted'
ORDER BY t.submitted_at DESC
";
$tests_result = $conn->query($tests_sql);

/* =========================
   FETCH APPROVED TESTS
========================= */
$approved_sql = "SELECT * FROM approved_tests ORDER BY created_at DESC";
$approved_result = $conn->query($approved_sql);

?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Admin - Manage Tests</title>
<link href="../assets/css/bootstrap.min.css" rel="stylesheet">
<script src="../assets/js/bootstrap.bundle.min.js"></script>
<style>
body { background: #f0f2f5; }
table { background: #fff; }
th, td { text-align: center; vertical-align: middle; }
</style>
</head>
<body>

<div class="container mt-4">

    <h3>Submitted Tests</h3>
    <a href="dashboard.php" class="btn btn-secondary mb-3">← Back to Dashboard</a>

    <?php if ($tests_result->num_rows > 0): ?>
    <table class="table table-bordered table-hover mb-5">
        <thead class="table-dark">
            <tr>
                <th>#</th>
                <th>Course Code</th>
                <th>Course Title</th>
                <th>Lecturer</th>
                <th>Department(s)</th>
                <th>Level</th>
                <th>Semester</th>
                <th>Submitted At</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php $counter = 1; while($row = $tests_result->fetch_assoc()): ?>
            <tr>
                <td><?= $counter++; ?></td>
                <td><?= htmlspecialchars($row['course_code']); ?></td>
                <td><?= htmlspecialchars($row['course_title']); ?></td>
                <td><?= htmlspecialchars($row['lecturer_name']); ?></td>
                <td>
                    <?php
                    $dept_stmt = $conn->prepare("
                        SELECT d.department_name 
                        FROM test_departments td
                        JOIN department d ON td.department_id = d.id
                        WHERE td.test_id = ?
                    ");
                    $dept_stmt->bind_param("i", $row['id']);
                    $dept_stmt->execute();
                    $dept_res = $dept_stmt->get_result();
                    $departments = [];
                    while ($d = $dept_res->fetch_assoc()) {
                        $departments[] = $d['department_name'];
                    }
                    echo implode(", ", $departments);
                    $dept_stmt->close();
                    ?>
                </td>
                <td><?= htmlspecialchars($row['level']); ?></td>
                <td><?= htmlspecialchars($row['semester']); ?></td>
                <td><?= htmlspecialchars($row['submitted_at']); ?></td>
                <td>
                    <a href="view_test.php?test_id=<?= $row['id']; ?>" class="btn btn-info btn-sm">View</a>
                    <a href="?action=approve&test_id=<?= $row['id']; ?>" class="btn btn-success btn-sm"
                       onclick="return confirm('Approve this test?');">Approve</a>
                    <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal"
                            data-bs-target="#rejectModal" data-testid="<?= $row['id']; ?>">Reject</button>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
        <p class="text-center mt-4">No submitted tests at the moment.</p>
    <?php endif; ?>

    <h3>Approved Tests</h3>
    <?php if ($approved_result->num_rows > 0): ?>
    <table class="table table-bordered table-hover">
        <thead class="table-dark">
            <tr>
                <th>#</th>
                <th>Course Code</th>
                <th>Course Title</th>
                <th>Lecturers</th>
                <th>Departments</th>
                <th>Level</th>
                <th>Semester</th>
                <th>Duration</th>
                <th>Allow Results</th>
                <th>Active</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php $counter = 1; while($row = $approved_result->fetch_assoc()): ?>
            <tr>
                <td><?= $counter++; ?></td>
                <td><?= htmlspecialchars($row['course_code']); ?></td>
                <td><?= htmlspecialchars($row['course_title']); ?></td>
                <td><?= htmlspecialchars($row['lecturers']); ?></td>
                <td><?= htmlspecialchars($row['departments']); ?></td>
                <td><?= htmlspecialchars($row['level']); ?></td>
                <td><?= htmlspecialchars($row['semester']); ?></td>
                <td><?= $row['duration'] ? htmlspecialchars($row['duration']) . ' mins' : 'Not Set'; ?></td>
                <td>
                    <a href="toggle_results.php?approved_id=<?= $row['id']; ?>"
                       class="btn btn-sm <?= $row['allow_results'] ? 'btn-success' : 'btn-secondary'; ?>">
                       <?= $row['allow_results'] ? 'Allowed' : 'Not Allowed'; ?>
                    </a>
                </td>
                <td><?= $row['is_active'] ? 'Yes' : 'No'; ?></td>
                <td>
                    <a href="set_timer.php?approved_id=<?= $row['id']; ?>" class="btn btn-primary btn-sm">Set Timer</a>
                    <a href="toggle_test.php?approved_id=<?= $row['id']; ?>"
                       class="btn btn-sm <?= $row['is_active'] ? 'btn-warning' : 'btn-success'; ?>"
                       onclick="return confirm('Change test status?');">
                       <?= $row['is_active'] ? 'Deactivate' : 'Activate'; ?>
                    </a>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
        <p class="text-center mt-4">No approved tests yet.</p>
    <?php endif; ?>

</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1" aria-labelledby="rejectModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="rejectModalLabel">Reject Test</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="reject_test_id" id="reject_test_id">
        <div class="mb-3">
            <label for="rejection_reason" class="form-label">Reason for Rejection:</label>
            <textarea name="rejection_reason" id="rejection_reason" class="form-control" rows="3" required></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-danger">Submit Rejection</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
      </div>
    </form>
  </div>
</div>

<script>
var rejectModal = document.getElementById('rejectModal');
rejectModal.addEventListener('show.bs.modal', function (event) {
    var button = event.relatedTarget;
    var testId = button.getAttribute('data-testid');
    document.getElementById('reject_test_id').value = testId;
});
</script>

</body>
</html>
