<?php
session_start();
include '../includes/connect.php';

if (!isset($_SESSION['matric_number'])) { 
    header("Location: login.php"); 
    exit(); 
}

$matric = $_SESSION['matric_number'];
$message = "";

// Fetch current department of student
$stmt = $conn->prepare("SELECT department FROM students WHERE matric_number = ?");
$stmt->bind_param("s", $matric);
$stmt->execute();
$current_data = $stmt->get_result()->fetch_assoc();
$current_dept = $current_data['department'] ?? '';

// Check the most recent department change request
$req_stmt = $conn->prepare("SELECT * FROM department_change_requests WHERE matric_number=? ORDER BY date_requested DESC LIMIT 1");
$req_stmt->bind_param("s", $matric);
$req_stmt->execute();
$req_data = $req_stmt->get_result()->fetch_assoc();

$request_exists = $req_data ? true : false;
$request_status = $req_data['status'] ?? '';
$admin_comment = $req_data['admin_comment'] ?? '';

// Only allow new request if last request is rejected or no request exists
$can_submit = !$request_exists || $request_status === 'rejected';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $can_submit) {
    $new_dept = trim($_POST['new_department'] ?? '');

    if (empty($new_dept)) {
        $message = "Please choose a new department.";
    } elseif (!isset($_FILES['proof']) || $_FILES['proof']['error'] !== UPLOAD_ERR_OK) {
        $message = "Please upload your proof document.";
    } else {
        $file_name = $_FILES['proof']['name'];
        $file_tmp  = $_FILES['proof']['tmp_name'];
        $file_size = $_FILES['proof']['size'];

        // Check allowed extensions
        $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf'];
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed_ext)) {
            $message = "Allowed file formats: PDF, JPG, JPEG, PNG.";
        } elseif ($file_size > 5 * 1024 * 1024) {
            $message = "File too large. Max size is 5MB.";
        } else {
            // -------------------------------
            // Upload folder with current year
            // -------------------------------
            $uploadBase = __DIR__ . "/../docs/";
            $yearFolder = date('Y') . "/"; // current year folder
            $uploadDir = $uploadBase . $yearFolder;

            // Create folder if not exists
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            // Sanitize matric number to remove slashes or invalid characters
            $safe_matric = preg_replace('/[^a-zA-Z0-9_-]/', '_', $matric);

            $filename = $safe_matric . "_" . time() . "." . $ext;
            $destination = $uploadDir . $filename;

            if (!move_uploaded_file($file_tmp, $destination)) {
                $message = "Failed to upload file. Destination: $destination";
            } else {
                $relative_path = "docs/" . $yearFolder . $filename;

                $sql = "INSERT INTO department_change_requests 
                        (matric_number, old_department, new_department, document_path, status, date_reviewed, admin_comment, date_requested)
                        VALUES (?, ?, ?, ?, 'pending', NULL, NULL, NOW())";

                $insert = $conn->prepare($sql);
                $insert->bind_param("ssss", $matric, $current_dept, $new_dept, $relative_path);

                if ($insert->execute()) {
                    $message = "Your department change request has been submitted successfully.";
                    $request_exists = true;
                    $request_status = 'pending';
                } else {
                    $message = "Database error: " . $insert->error;
                    @unlink($destination);
                }
            }
        }
    }
}

// Fetch departments excluding current
$departments = [];
$dept_query = $conn->query("SELECT department_name FROM department ORDER BY department_name ASC");
while ($row = $dept_query->fetch_assoc()) {
    if ($row['department_name'] !== $current_dept) {
        $departments[] = $row['department_name'];
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Department Change Request | UNIOSUN CBT</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="../assets/css/bootstrap.min.css" rel="stylesheet">
<style>
:root {
    --glass-bg: rgba(255,255,255,0.08);
    --glass-border: rgba(255,255,255,0.12);
    --accent: #28a745;
}

* {
    box-sizing: border-box;
}

body, html {
    margin: 0;
    padding: 0;
    font-family: Arial, sans-serif;
    min-height: 100vh;
    background: url('../assets/img/logo.png') no-repeat center center/cover;
    background-attachment: fixed;
    color: #fff;
}

body::before {
    content: "";
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.65);
    z-index: 0;
}

.container {
    position: relative;
    z-index: 2;
    max-width: 500px;
    margin: 60px auto;
    padding: 20px;
}

.card {
    background: var(--glass-bg);
    border: 1px solid var(--glass-border);
    backdrop-filter: blur(12px);
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 0 20px rgba(0,0,0,0.3);
}

h4 { 
    font-weight: 700; 
    margin-bottom: 10px; 
    color: #fff;
}

p.note { 
    color: #ccc; 
    margin-bottom: 18px; 
}

select, input[type="file"] {
    width: 100%;
    padding: 10px 12px;
    border-radius: 8px;
    border: 1px solid rgba(255,255,255,0.2);
    background: rgba(255,255,255,0.05);
    color: #fff;
    margin-bottom: 12px;
}

select option {
    color: #000;
}

.btn {
    font-weight: 600;
    padding: 8px 18px;
    border-radius: 8px;
}

.btn-primary { 
    background: var(--accent);
    border: none;
    color: #fff;
}

.btn-primary:hover { 
    background: #218838;
}

.btn-outline-secondary { 
    border: 1px solid var(--accent);
    color: var(--accent);
    background: transparent;
}

.btn-outline-secondary:hover { 
    background: var(--accent);
    color: #fff;
}

.message {
    margin-bottom: 12px;
    padding: 8px 12px;
    border-radius: 8px;
    font-weight: 600;
}

.message.success { color: #28a745; }
.message.error { color: #ff4c4c; }

.status {
    margin-bottom: 12px;
    padding: 8px 12px;
    border-radius: 8px;
    background: rgba(255,255,255,0.1);
}

@media(max-width:768px){
    .container { 
        margin: 40px 12px; 
        padding: 20px; 
    }
    h4 { font-size: 1.4rem; }
    .btn { font-size: 0.9rem; padding: 6px 14px; }
}
</style>
</head>
<body>

<div class="container">
  <div class="card">

    <h4>Department Change Request</h4>
    <p class="note">Upload proof (transfer letter / admin form). Admin will review and approve.</p>

    <?php if ($message): ?>
        <div class="message <?php echo (strpos($message,'submitted')!==false) ? 'success' : 'error'; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <?php if ($request_exists): ?>
        <div class="status <?php echo $request_status; ?>">
            Your department change request is <strong><?php echo ucfirst($request_status); ?></strong>.
            <?php if($admin_comment): ?>
                <br>Admin Comment: <?php echo htmlspecialchars($admin_comment); ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($can_submit): ?>
        <form method="post" enctype="multipart/form-data">
          <label>Select New Department</label>
          <select name="new_department" required>
            <option value="">-- Choose Department --</option>
            <?php foreach ($departments as $d): ?>
                <option value="<?php echo htmlspecialchars($d); ?>"><?php echo htmlspecialchars($d); ?></option>
            <?php endforeach; ?>
          </select>

          <label>Upload Proof (PDF, JPG, PNG) — Max 5MB</label>
          <input type="file" name="proof" accept=".pdf,image/*" required>

          <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:10px;">
            <button type="submit" class="btn btn-primary">Submit Request</button>
            <a href="dashboard.php" class="btn btn-outline-secondary">Back To Dashboard</a>
          </div>
        </form>
    <?php elseif ($request_status === 'pending'): ?>
        <p>You cannot submit a new request while your last request is pending.</p>
    <?php endif; ?>

  </div>
</div>

</body>
</html>
