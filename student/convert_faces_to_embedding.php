<?php
/*require '../includes/connect.php';

$facesDir = __DIR__ . '/../uploads/students/';
$python   = "C:\\Users\\User\\AppData\\Local\\Programs\\Python\\Python310\\python.exe";
$script  = "C:\\xampp\\htdocs\\uniosun-CBT\\student\\generate_embedding.py";

$images = glob($facesDir . "*.{jpg,jpeg,png}", GLOB_BRACE);

foreach ($images as $image) {

    // filename → matric number
    $filename = pathinfo($image, PATHINFO_FILENAME);
    $matric = str_replace("_", "/", $filename);

    $cmd = sprintf(
        '"%s" "%s" %s 2>&1',
        $python,
        $script,
        escapeshellarg($image)
    );

    $output = shell_exec($cmd);
    $data = json_decode(trim($output), true);

    if (!$data || $data['status'] !== "SUCCESS") {
        echo "❌ Failed: $matric<br>";
        continue;
    }

    $embedding = json_encode($data['embedding']);

    $stmt = $conn->prepare(
        "UPDATE students SET face_embedding = ? WHERE matric_number = ?"
    );
    $stmt->bind_param("ss", $embedding, $matric);
    $stmt->execute();

    echo "✅ Saved embedding for $matric<br>";
}
