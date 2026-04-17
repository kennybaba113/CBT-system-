<?php
header('Content-Type: application/json');

$dir = __DIR__ . "/temp";

if (!is_dir($dir)) {
    mkdir($dir, 0777, true);
}

$file = $dir . "/test_write.txt";
$result = file_put_contents($file, "PHP CAN WRITE FILES");

if ($result === false) {
    echo json_encode([
        "status" => "FAILED",
        "path" => $file
    ]);
} else {
    echo json_encode([
        "status" => "SUCCESS",
        "path" => $file
    ]);
}
