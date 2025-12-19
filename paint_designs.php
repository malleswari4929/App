<?php
header("Content-Type: application/json");
require "db.php";

//
// 1️⃣ Get LATEST paint request
//
$r = $conn->query("
    SELECT id, room_type, sunlight, details 
    FROM paint_requests 
    ORDER BY id DESC 
    LIMIT 1
");

if ($r->num_rows == 0) {
    echo json_encode(["status" => "error", "message" => "No request found"]);
    exit;
}

$request = $r->fetch_assoc();
$request_id     = $request["id"];
$room_type      = $request["room_type"];
$sunlight       = $request["sunlight"];
$preferred_color = "%" . $request["details"] . "%";

$designs = [];


//
// 2️⃣ STRONG MATCH — room_type + sunlight + colour
//
$stmt = $conn->prepare("
    SELECT * FROM paint_templates
    WHERE room_type = ?
    AND sunlight_direction = ?
    AND colours LIKE ?
    LIMIT 5
");
$stmt->bind_param("sss", $room_type, $sunlight, $preferred_color);
$stmt->execute();
$result = $stmt->get_result();
$designs = $result->fetch_all(MYSQLI_ASSOC);


//
// 3️⃣ If less than 5 → match only room_type + sunlight
//
if (count($designs) < 5) {
    $needed = 5 - count($designs);

    $stmt2 = $conn->prepare("
        SELECT * FROM paint_templates
        WHERE room_type = ?
        AND sunlight_direction = ?
        LIMIT ?
    ");
    $stmt2->bind_param("ssi", $room_type, $sunlight, $needed);
    $stmt2->execute();

    $extra = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);
    $designs = array_merge($designs, $extra);
}


//
// 4️⃣ Still < 5? → fill with random designs
//
if (count($designs) < 5) {
    $needed = 5 - count($designs);

    $stmt3 = $conn->prepare("
        SELECT * FROM paint_templates
        ORDER BY RAND()
        LIMIT ?
    ");
    $stmt3->bind_param("i", $needed);
    $stmt3->execute();

    $extra2 = $stmt3->get_result()->fetch_all(MYSQLI_ASSOC);
    $designs = array_merge($designs, $extra2);
}


//
// 5️⃣ Store 5 designs in shown_designs table
//
foreach ($designs as $d) {

    $stmtSave = $conn->prepare("
        INSERT INTO shown_designs (request_id, design_id)
        VALUES (?, ?)
    ");

    $stmtSave->bind_param("ii", $request_id, $d["id"]);
    $stmtSave->execute();
}


//
// 6️⃣ Return response
//
echo json_encode([
    "status" => "success",
    "request_id" => $request_id,
    "designs" => $designs
]);

?>
