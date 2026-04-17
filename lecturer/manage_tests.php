<?php
session_start();
include '../includes/connect.php';
include '../includes/page_history.php';

if (!isset($_SESSION['lecturer_id'])) {
    header("Location: login.php");
    exit();
}

$lecturer_id = $_SESSION['lecturer_id'];

// Clean page history
if (!empty($_SESSION['page_history'])) {
    array_pop($_SESSION['page_history']);
}

// Fetch tests created by this lecturer
$sql = "SELECT * FROM tests WHERE lecturer_id = ? ORDER BY id DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $lecturer_id);
$stmt->execute();
$result = $stmt->get_result();

// Helper function to fetch department names
function getTestDepartments($conn, $test_id) {
    $dept_sql = "SELECT d.department_name 
                 FROM test_departments td 
                 JOIN department d ON td.department_id = d.id 
                 WHERE td.test_id = ?";
    $dept_stmt = $conn->prepare($dept_sql);
    $dept_stmt->bind_param("i", $test_id);
    $dept_stmt->execute();
    $dept_res = $dept_stmt->get_result();
    $names = [];
    while ($row = $dept_res->fetch_assoc()) {
        $names[] = $row['department_name'];
    }
    return $names;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Tests</title>
<link href="../assets/css/bootstrap.min.css" rel="stylesheet">
<link rel="icon" type="image/png" href="../assets/img/logo.png">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<style>
/* ======= BODY & CONTAINER ======= */
body {
    margin: 0;
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, #1f4037, #99f2c8);
    min-height: 100vh;
    color: #fff;
}
.container {
    position: relative;
    max-width: 1400px;
    margin: 50px auto;
    padding: 20px;
}

/* ======= CARD ======= */
.card {
    background: rgba(255,255,255,0.05);
    backdrop-filter: blur(15px);
    border-radius: 20px;
    border: 1px solid rgba(255,255,255,0.1);
    box-shadow: 0 10px 30px rgba(0,0,0,0.5);
    overflow: hidden;
}
.card-header {
    background: linear-gradient(90deg, #00b4d8, #0077b6);
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 18px 25px;
    border-bottom: 1px solid rgba(255,255,255,0.1);
}
.card-header h4 { margin: 0; font-weight: 600; color: #fff; }
.btn-light {
    background: rgba(255,255,255,0.15);
    border: none;
    color: #fff;
    font-weight: 500;
}
.btn-light:hover { background: #00b4d8; color: #fff; }
.card-body { padding: 25px; }

/* ======= TABLE STYLES ======= */
.table-container { overflow-x: auto; }
.table {
    width: 100%;
    table-layout: fixed;
    border-radius: 12px;
    overflow: hidden;
    background: rgba(0,0,0,0.3);
    color: #fff;
}
.table thead th {
    background: rgba(0,0,0,0.4);
    color: #00ffff;
    font-size: 13px;
    text-transform: uppercase;
    padding: 14px;
    text-align: left;
}
.table tbody td {
    padding: 12px;
    font-size: 13px;
    vertical-align: middle;
    border-color: rgba(255,255,255,0.05);
    word-wrap: break-word;
}
.table-hover tbody tr:hover {
    background: rgba(255,255,255,0.1);
    transition: all 0.3s ease;
}

/* ======= BADGES ======= */
.badge {
    font-size: 11px;
    padding: 6px 10px;
    border-radius: 8px;
    font-weight: 500;
}
.badge-allowed { background: #28a745; }
.badge-blocked { background: #6c757d; }
.badge-draft { background: #6c757d; }
.badge-submitted { background: #ffc107; color: #000; }
.badge-approved { background: #17a2b8; }
.badge-active { background: #198754; }
.badge-rejected { background: #dc3545; }
.badge-inactive { background: #6c757d; }

/* ======= ACTION BUTTONS ======= */
.actions { display: flex; flex-direction: column; gap: 6px; }
.actions .btn { font-size: 12px; padding: 5px 8px; transition: 0.2s; }
.actions .btn:hover { transform: scale(1.05); }

/* ======= RESPONSIVE ======= */
@media (max-width: 768px) {
    .card-header { flex-direction: column; gap: 10px; text-align: center; }
    .actions { flex-direction: row; flex-wrap: wrap; gap: 4px; }
    .table td, .table th { font-size: 12px; padding: 8px; }
}
</style>
</head>
<body>

<div class="container">
  <div class="card">
    <div class="card-header">
      <h4>📘 Manage Tests</h4>
      <a href="create_test.php" class="btn btn-light btn-sm">+ Create New Test</a>
    </div>

    <div class="card-body">
      <div class="mb-4 text-end">
        <a href="dashboard.php" class="btn btn-primary btn-sm">🏠 Dashboard</a>
      </div>

      <?php if ($result->num_rows > 0): ?>
      <div class="table-container">
        <table class="table table-hover table-bordered">
          <thead>
            <tr>
              <th>#</th>
              <th>Code</th>
              <th>Title</th>
              <th>Departments</th>
              <th>Level</th>
              <th>Semester</th>
              <th>Results</th>
              <th>Actions</th>
              <th>Status</th>
              <th>Rejection Reason</th>
            </tr>
          </thead>
          <tbody>
            <?php $counter = 1; while ($row = $result->fetch_assoc()): 
                $testStatus = $row['status'] ?? 'draft';
            ?>
            <tr>
              <td><?= $counter++; ?></td>
              <td><strong><?= htmlspecialchars($row['course_code']); ?></strong></td>
              <td><?= htmlspecialchars($row['course_title']); ?></td>
              <td><?= implode(", ", getTestDepartments($conn, $row['id'])); ?></td>
              <td><?= htmlspecialchars($row['level']); ?></td>
              <td><?= htmlspecialchars($row['semester']); ?></td>

              <td>
                <?php if ($row['allow_results']): ?>
                    <span class="badge badge-allowed">Allowed</span>
                <?php else: ?>
                    <span class="badge badge-blocked">Blocked</span>
                <?php endif; ?>
              </td>

              <td>
                <div class="actions">
                <?php if ($testStatus === 'draft' || $testStatus === 'rejected'): ?>
                    <a href="add_questions.php?test_id=<?= $row['id']; ?>" class="btn btn-success btn-sm">Add Q</a>
                    <a href="edit_test.php?id=<?= $row['id']; ?>" class="btn btn-warning btn-sm text-dark">Edit</a>
                    <a href="submit_test.php?test_id=<?= $row['id']; ?>" 
                       class="btn btn-primary btn-sm"
                       onclick="return confirm('Submit test? You will not edit again.')">
                       Submit
                    </a>
                    <a href="delete_tests.php?test_id=<?= $row['id']; ?>" 
                       class="btn btn-danger btn-sm"
                       onclick="return confirm('Delete test?')">
                       Delete
                    </a>
                <?php else: ?>
                    <a href="view.php?test_id=<?= $row['id']; ?>" class="btn btn-info btn-sm text-white">View</a>
                    <a href="view_students.php?test_id=<?= $row['id']; ?>" class="btn btn-dark btn-sm">Students</a>
                <?php endif; ?>
                </div>
              </td>

              <td>
                <?php
                $statusClass = [
                    'draft'=>'badge-draft',
                    'submitted'=>'badge-submitted',
                    'approved'=>'badge-approved',
                    'active'=>'badge-active',
                    'rejected'=>'badge-rejected',
                    'inactive'=>'badge-inactive'
                ];
                ?>
                <span class="badge <?= $statusClass[$testStatus] ?? 'badge-draft' ?>">
                    <?= ucfirst($testStatus); ?>
                </span>
              </td>

              <td><?= htmlspecialchars($row['rejection_reason'] ?? '-'); ?></td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
      <?php else: ?>
        <p class="text-center text-muted">No tests created yet.</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
