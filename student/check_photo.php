<?php
header('Content-Type: application/json');
$matric = $_GET['matric'] ?? '';

// CONVERT 2023/49155 → 2023_49155 for filename
$filename = str_replace('/', '_', $matric);

$photo_paths = [
    "../uploads/students/{$filename}.jpg",
    "../uploads/students/{$filename}.png",
    "../uploads/students/{$filename}.jpeg"
];

$exists = false;
foreach($photo_paths as $path) {
    if(file_exists($path)) {
        $exists = true;
        break;
    }
}

echo json_encode([
    'exists' => $exists,
    'matric' => $matric,
    'filename' => $filename
]);
?>
