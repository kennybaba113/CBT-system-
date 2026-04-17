<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['matric_number'])) {
    echo json_encode(["status" => "NO_SESSION"]);
    exit;
}

$rawMatric = $_SESSION['matric_number'];

// READ INPUT
$raw = file_get_contents("php://input");
$input = json_decode($raw, true);

// Get test_id
$test_id = intval($input['test_id'] ?? 0);
if ($test_id === 0) {
    echo json_encode(["status" => "NO_TEST_ID"]);
    exit;
}

// -------------------------
// START PROCTORING SESSION (NO FACE VERIFICATION)
// -------------------------

$payload = [
    "matric_number" => $rawMatric,
    "exam_id" => $test_id
];

$ch = curl_init("http://127.0.0.1:8000/proctor/start");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
    echo json_encode(["status" => "CURL_ERROR", "error" => $curlError]);
    exit;
}

if ($httpCode !== 200) {
    echo json_encode([
        "status" => "API_ERROR",
        "http_code" => $httpCode,
        "response" => $response
    ]);
    exit;
}

$data = json_decode($response, true);

if (!$data || $data['status'] !== 'SUCCESS') {
    echo json_encode(["status" => "FAILED_TO_START", "details" => $data]);
    exit;
}

// Store session ID for WebSocket connection
$_SESSION['proctor_session_id'] = $data['session_id'];
$_SESSION['proctoring_active'] = true;

// Return success - frontend will connect WebSocket
echo json_encode([
    "status" => "PROCTORING_STARTED",
    "session_id" => $data['session_id'],
    "websocket_url" => "ws://127.0.0.1:8000/proctor/ws/" . $data['session_id'],
    "redirect" => "exam_page.php?test_id=" . $test_id . "&session=" . $data['session_id']
]);