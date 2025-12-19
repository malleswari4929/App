<?php
header("Content-Type: application/json");
require "db.php";

// Read input (form-data or JSON)
$design_id = $_POST["design_id"] ?? null;

if (!$design_id) {
    $raw = json_decode(file_get_contents("php://input"), true);
    $design_id = $raw["design_id"] ?? null;
}

if (!$design_id) {
    echo json_encode([
        "status" => "error",
        "message" => "design_id is required"
    ]);
    exit;
}


// 1️⃣ Get latest paint_request
$q = $conn->query("
    SELECT id FROM paint_requests
    ORDER BY id DESC
    LIMIT 1
");

if ($q->num_rows == 0) {
    echo json_encode([
        "status" => "error",
        "message" => "No paint request found"
    ]);
    exit;
}

$request = $q->fetch_assoc();
$request_id = $request["id"];


// 2️⃣ Validate: is design_id in the shown 5 designs?
$check = $conn->prepare("
    SELECT id FROM shown_designs
    WHERE request_id = ? AND design_id = ?
");
$check->bind_param("ii", $request_id, $design_id);
$check->execute();
$result = $check->get_result();

if ($result->num_rows == 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid design selection. This design was not shown to the user."
    ]);
    exit;
}


// 3️⃣ Store selected design in paint_requests
$stmt = $conn->prepare("
    UPDATE paint_requests
    SET selected_design = ?
    WHERE id = ?
");
$stmt->bind_param("ii", $design_id, $request_id);
$stmt->execute();


// 4️⃣ Return response
echo json_encode([
    "status" => "success",
    "message" => "Design selected successfully",
    "request_id" => $request_id,
    "selected_design" => $design_id
]);

?>
