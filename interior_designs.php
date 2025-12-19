<?php
header("Content-Type: application/json");
require "db.php";

/* ------------------------------------------------
   1. GET LATEST INTERIOR REQUEST
------------------------------------------------ */
$r = $conn->query("
    SELECT id, room_type, style_preference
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

$req = $r->fetch_assoc();
$request_id = $req['id'];
$room_type = $req['room_type'];
$style = $req['style_preference'];

/* ------------------------------------------------
   2. MATCH DESIGNS (PRIORITY LOGIC)
------------------------------------------------ */
$designs = [];

/* STEP 1: room_type + style */
$stmt1 = $conn->prepare("
    SELECT * FROM interior_templates
    WHERE room_type = ?
      AND style = ?
    LIMIT 5
");
$stmt1->bind_param("ss", $room_type, $style);
$stmt1->execute();
$res1 = $stmt1->get_result();

while ($row = $res1->fetch_assoc()) {
    $designs[$row['id']] = $row;
}

/* STEP 2: room_type only */
if (count($designs) < 5) {
    $needed = 5 - count($designs);

    $stmt2 = $conn->prepare("
        SELECT * FROM interior_templates
        WHERE room_type = ?
        LIMIT ?
    ");
    $stmt2->bind_param("si", $room_type, $needed);
    $stmt2->execute();
    $res2 = $stmt2->get_result();

    while ($row = $res2->fetch_assoc()) {
        $designs[$row['id']] = $row;
    }
}

/* STEP 3: random fill */
if (count($designs) < 5) {
    $needed = 5 - count($designs);

    $stmt3 = $conn->prepare("
        SELECT * FROM interior_templates
        ORDER BY RAND()
        LIMIT ?
    ");
    $stmt3->bind_param("i", $needed);
    $stmt3->execute();
    $res3 = $stmt3->get_result();

    while ($row = $res3->fetch_assoc()) {
        $designs[$row['id']] = $row;
    }
}

/* ------------------------------------------------
   3. STORE 5 DESIGNS INTO shown_interior_designs
------------------------------------------------ */
$conn->query("
    DELETE FROM shown_interior_designs
    WHERE request_id = $request_id
");

foreach ($designs as $d) {
    $stmtSave = $conn->prepare("
        INSERT INTO shown_interior_designs (request_id, design_id)
        VALUES (?, ?)
    ");
    $stmtSave->bind_param("ii", $request_id, $d['id']);
    $stmtSave->execute();
}

/* ------------------------------------------------
   4. RETURN DESIGNS TO FRONTEND
------------------------------------------------ */
echo json_encode([
    "status" => "success",
    "request_id" => $request_id,
    "matched_on" => [
        "room_type" => $room_type,
        "style" => $style
    ],
    "designs" => array_values($designs)
]);
