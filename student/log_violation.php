<?php
session_start();
header('Content-Type: application/json');

// Check session
if (!isset($_SESSION['matric_number'])) {
    echo json_encode(["status" => "error", "message" => "Not logged in"]);
    exit;
}

// Get JSON input
$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

if (!$data || !isset($data['test_id']) || !isset($data['violation_type'])) {
    echo json_encode(["status" => "error", "message" => "Invalid data"]);
    exit;
}

$test_id = intval($data['test_id']);
$matric_number = $_SESSION['matric_number'];
$violation_type = $data['violation_type'];
$message = $data['message'] ?? '';
$severity = $data['severity'] ?? 'MEDIUM'; // Default severity
$risk_score = $data['risk_score'] ?? 0.0;
$timestamp = $data['timestamp'] ?? date('Y-m-d H:i:s');

// Get proctor session ID from session
$session_id = $_SESSION['proctor_session_id'] ?? "UNKNOWN_{$test_id}_{$matric_number}";

// Build details JSON
$details = json_encode([
    'message' => $message,
    'time_remaining' => $data['time_remaining'] ?? 0,
    'page' => $data['page'] ?? 1,
    'matric_number' => $matric_number,
    'test_id' => $test_id,
    'client_timestamp' => $timestamp
]);

// Save to database
include '../includes/connect.php';

$insert_sql = "INSERT INTO violation_events 
               (session_id, timestamp, violation_type, severity, risk_score_at_time, screenshot_path, details) 
               VALUES (?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($insert_sql);
$screenshot_path = $data['screenshot_path'] ?? null; // Optional screenshot

$stmt->bind_param("ssssdss", 
    $session_id, 
    $timestamp, 
    $violation_type, 
    $severity, 
    $risk_score, 
    $screenshot_path, 
    $details
);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Violation logged",
        "violation_id" => $stmt->insert_id,
        "session_id" => $session_id
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to log violation: " . $conn->error
    ]);
}
?>