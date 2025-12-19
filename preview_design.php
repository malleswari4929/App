<?php
header("Content-Type: application/json");
require "db.php";

/* ===============================
   GET LATEST REQUEST WITH SELECTED DESIGN
================================ */
$q = $conn->query("
    SELECT id, room_image, selected_design
    FROM paint_requests
    WHERE selected_design IS NOT NULL
    ORDER BY id DESC
    LIMIT 1
");

if ($q->num_rows === 0) {
    echo json_encode([
        "status" => "error",
        "message" => "No selected design found"
    ]);
    exit;
}

$request     = $q->fetch_assoc();
$request_id  = $request["id"];
$design_id   = $request["selected_design"];
$room_image  = $request["room_image"]; // uploads/xxxx.jpg

/* ===============================
   GET PAINT COLOR FROM SELECTED DESIGN
================================ */
$d = $conn->query("
    SELECT colours
    FROM paint_templates
    WHERE id = $design_id
");

if ($d->num_rows === 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Paint template not found"
    ]);
    exit;
}

$template   = $d->fetch_assoc();
$paintColor = strtolower(trim(explode(",", $template["colours"])[0]));

/* ===============================
   PATH SETUP
================================ */
$python = "C:\\Users\\user\\AppData\\Local\\Programs\\Python\\Python313\\python.exe";
$python_script = "C:\\xampp\\htdocs\\App\\paint_preview.py";

$room_image_full  = "C:\\xampp\\htdocs\\App\\" . $room_image;
$output_path      = "outputs/preview_" . $request_id . "_" . time() . ".jpg";
$output_path_full = "C:\\xampp\\htdocs\\App\\" . $output_path;

/* ===============================
   RUN PYTHON
================================ */
$cmd = "\"$python\" \"$python_script\" \"$room_image_full\" \"$paintColor\" \"$output_path_full\" 2>&1";
exec($cmd, $out, $status);

if ($status !== 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Preview generation failed",
        "python_output" => $out
    ]);
    exit;
}

/* ===============================
   SAVE PREVIEW PATH
================================ */
$conn->query("
    UPDATE paint_requests
    SET preview_clean = '$output_path'
    WHERE id = $request_id
");

/* ===============================
   RESPONSE
================================ */
echo json_encode([
    "status" => "success",
    "request_id" => $request_id,
    "selected_design" => $design_id,
    "preview_image" => $output_path
]);
