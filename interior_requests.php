<?php
header("Content-Type: application/json");
require "db.php";

/* -----------------------------
   1. READ FORM-DATA
----------------------------- */
$room_type = $_POST['room_type'] ?? null;
$length = $_POST['length_ft'] ?? null;
$width = $_POST['width_ft'] ?? null;

$include_furniture = $_POST['include_furniture'] ?? 0;
$furniture_details = $_POST['furniture_details'] ?? null;

$style_preference = $_POST['style_preference'] ?? null;
$current_wall_colour = $_POST['current_wall_colour'] ?? null;
$match_paint_colour = $_POST['match_paint_colour'] ?? 0;
$other_details = $_POST['other_details'] ?? null;

/* -----------------------------
   2. VALIDATION
----------------------------- */
if (!$room_type || !$length || !$width) {
    echo json_encode([
        "status" => "error",
        "message" => "room_type, length_ft and width_ft are required"
    ]);
    exit;
}

/* -----------------------------
   3. IMAGE UPLOAD
----------------------------- */
$uploadDir = "uploads/";
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$room_image = null;
$furniture_image = null;

if (isset($_FILES['room_image']) && $_FILES['room_image']['error'] === 0) {
    $room_image = $uploadDir . time() . "_room_" . basename($_FILES['room_image']['name']);
    move_uploaded_file($_FILES['room_image']['tmp_name'], $room_image);
}

if (isset($_FILES['furniture_image']) && $_FILES['furniture_image']['error'] === 0) {
    $furniture_image = $uploadDir . time() . "_furniture_" . basename($_FILES['furniture_image']['name']);
    move_uploaded_file($_FILES['furniture_image']['tmp_name'], $furniture_image);
}

/* -----------------------------
   4. INSERT INTO DATABASE
----------------------------- */
$stmt = $conn->prepare("
    INSERT INTO interior_requests (
        room_type,
        room_image,
        length_ft,
        width_ft,
        include_furniture,
        furniture_image,
        furniture_details,
        style_preference,
        current_wall_colour,
        match_paint_colour,
        other_details
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");

$stmt->bind_param(
    "ssiiissssis",
    $room_type,
    $room_image,
    $length,
    $width,
    $include_furniture,
    $furniture_image,
    $furniture_details,
    $style_preference,
    $current_wall_colour,
    $match_paint_colour,
    $other_details
);

$stmt->execute();

/* -----------------------------
   5. RESPONSE
----------------------------- */
echo json_encode([
    "status" => "success",
    "message" => "Interior request saved successfully",
    "request_id" => $stmt->insert_id
]);
