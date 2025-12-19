<?php
header("Content-Type: application/json");
require "db.php";

/* ---------------------------------
   1. GET LATEST INTERIOR REQUEST
--------------------------------- */
$q = $conn->query("
    SELECT id, room_image, selected_design
    FROM interior_requests
    ORDER BY id DESC
    LIMIT 1
");

if (!$q || $q->num_rows === 0) {
    echo json_encode([
        "status" => "error",
        "message" => "No interior request found"
    ]);
    exit;
}

$row = $q->fetch_assoc();
$requestId   = $row['id'];
$roomImageDB = $row['room_image'];
$designId   = $row['selected_design'];

/* ---------------------------------
   2. ROOM IMAGE PATH (DB already has uploads/)
--------------------------------- */
$roomImagePath = __DIR__ . "/" . $roomImageDB;

if (!file_exists($roomImagePath)) {
    echo json_encode([
        "status" => "error",
        "message" => "Room image not found",
        "path" => $roomImagePath
    ]);
    exit;
}

/* ---------------------------------
   3. GET DESIGN IMAGE URL
--------------------------------- */
$d = $conn->query("
    SELECT image_url
    FROM interior_templates
    WHERE id = $designId
");

if (!$d || $d->num_rows === 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Selected design not found"
    ]);
    exit;
}

$design = $d->fetch_assoc();
$designUrl = $design['image_url'];

if (!$designUrl) {
    echo json_encode([
        "status" => "error",
        "message" => "Design image URL empty"
    ]);
    exit;
}

/* ---------------------------------
   4. DOWNLOAD DESIGN IMAGE (LOCAL)
--------------------------------- */
$designDir = __DIR__ . "/designs/";
if (!is_dir($designDir)) {
    mkdir($designDir, 0777, true);
}

$designPath = $designDir . "design_" . $requestId . ".jpg";

$designImageData = @file_get_contents($designUrl);
if ($designImageData === false) {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to download design image"
    ]);
    exit;
}

file_put_contents($designPath, $designImageData);

/* ---------------------------------
   5. OUTPUT PATH
--------------------------------- */
$outputDir = __DIR__ . "/outputs/";
if (!is_dir($outputDir)) {
    mkdir($outputDir, 0777, true);
}

$outputFile = "final_" . $requestId . "_" . time() . ".jpg";
$outputPath = $outputDir . $outputFile;

/* ---------------------------------
   6. RUN PYTHON SCRIPT
--------------------------------- */
$pythonPath = "C:\\Users\\user\\AppData\\Local\\Programs\\Python\\Python313\\python.exe";
$scriptPath = "C:\\xampp\\htdocs\\App\\interior_preview.py";

$cmd = "\"$pythonPath\" \"$scriptPath\" "
     . "\"$roomImagePath\" "
     . "\"$designPath\" "
     . "\"$outputPath\" 2>&1";

exec($cmd, $output, $returnCode);

/* ---------------------------------
   7. HANDLE RESULT
--------------------------------- */
if ($returnCode !== 0 || !file_exists($outputPath)) {
    echo json_encode([
        "status" => "error",
        "message" => "Interior preview generation failed",
        "debug" => $output
    ]);
    exit;
}

/* ---------------------------------
   8. SAVE OUTPUT PATH IN DB
--------------------------------- */
$conn->query("
    UPDATE interior_requests
    SET preview_with_furniture = 'outputs/$outputFile'
    WHERE id = $requestId
");

/* ---------------------------------
   9. SUCCESS RESPONSE
--------------------------------- */
echo json_encode([
    "status" => "success",
    "image"  => "outputs/$outputFile"
]);
