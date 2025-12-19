<?php
header("Content-Type: application/json");
require "db.php";

/* -----------------------------
   1. READ INPUT (form-data / JSON)
----------------------------- */
$design_id = $_POST['design_id'] ?? null;

if (!$design_id) {
    $input = json_decode(file_get_contents("php://input"), true);
    $design_id = $input['design_id'] ?? null;
}

if (!$design_id) {
    echo json_encode([
        "status" => "error",
        "message" => "design_id is required"
    ]);
    exit;
}

/* -----------------------------
   2. GET LATEST INTERIOR REQUEST
----------------------------- */
$r = $conn->query("
    SELECT id
    FROM interior_requests
    ORDER BY id DESC
    LIMIT 1
");

if ($r->num_rows == 0) {
    echo json_encode([
        "status" => "error",
        "message" => "No interior request found"
    ]);
    exit;
}

$request = $r->fetch_assoc();
$request_id = $request['id'];

/* -----------------------------
   3. VERIFY DESIGN IS FROM SHOWN 5
----------------------------- */
$check = $conn->prepare("
    SELECT id
    FROM shown_interior_designs
    WHERE request_id = ?
      AND design_id = ?
");
$check->bind_param("ii", $request_id, $design_id);
$check->execute();
$res = $check->get_result();

if ($res->num_rows == 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid design selection"
    ]);
    exit;
}

/* -----------------------------
   4. SAVE SELECTED DESIGN
----------------------------- */
$stmt = $conn->prepare("
    UPDATE interior_requests
    SET selected_design = ?
    WHERE id = ?
");
$stmt->bind_param("ii", $design_id, $request_id);
$stmt->execute();

/* -----------------------------
   5. RESPONSE
----------------------------- */
echo json_encode([
    "status" => "success",
    "message" => "Interior design selected successfully",
    "request_id" => $request_id,
    "selected_design" => $design_id
]);
