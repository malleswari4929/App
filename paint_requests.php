<?php
header("Content-Type: application/json");
require "db.php";

// ------------ 1️⃣ Collect Inputs ------------
$user_id        = $_POST["user_id"] ?? '';
$room_type      = $_POST["room_type"] ?? '';
$sunlight       = $_POST["sunlight"] ?? '';
$length_ft      = $_POST["length_ft"] ?? null;
$width_ft       = $_POST["width_ft"] ?? null;
$has_furniture  = $_POST["has_furniture"] ?? 0;
$match_furniture = $_POST["match_furniture"] ?? 0;
$details        = $_POST["details"] ?? '';


// ------------ 2️⃣ Validate Required Fields ------------
if (!$user_id || !$room_type || !$sunlight) {
    echo json_encode([
        "status" => "error",
        "message" => "Required fields missing"
    ]);
    exit;
}


// ------------ 3️⃣ Upload Room Image ------------
if (!isset($_FILES["room_image"]) || $_FILES["room_image"]["error"] !== 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Room image required"
    ]);
    exit;
}

$folder = "uploads/";
if (!file_exists($folder)) mkdir($folder, 0777, true);

$room_image_path = $folder . time() . "_room_" . basename($_FILES["room_image"]["name"]);
move_uploaded_file($_FILES["room_image"]["tmp_name"], $room_image_path);


// ------------ 4️⃣ Upload Furniture Image (Optional) ------------
$furniture_image_path = null;

if (isset($_FILES["furniture_image"]) && $_FILES["furniture_image"]["error"] == 0) {

    $furniture_image_path = $folder . time() . "_furniture_" . basename($_FILES["furniture_image"]["name"]);
    move_uploaded_file($_FILES["furniture_image"]["tmp_name"], $furniture_image_path);
}


// ------------ 5️⃣ Insert into Database ------------
$stmt = $conn->prepare("
    INSERT INTO paint_requests 
    (user_id, room_type, room_image, furniture_image, sunlight, length_ft, width_ft,
     has_furniture, match_furniture, details)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");

$stmt->bind_param(
    "isssssiiis",
    $user_id,
    $room_type,
    $room_image_path,
    $furniture_image_path,
    $sunlight,
    $length_ft,
    $width_ft,
    $has_furniture,
    $match_furniture,
    $details
);

$stmt->execute();


// ------------ 6️⃣ Success Response ------------
echo json_encode([
    "status" => "success",
    "message" => "Inputs saved successfully",
    "request_id" => $stmt->insert_id
]);

?>
