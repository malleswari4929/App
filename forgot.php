<?php
header("Content-Type: application/json");
require "db.php";

$data = json_decode(file_get_contents("php://input"), true);
$email = $data['email'] ?? '';

if (!$email) {
    echo json_encode(["status" => "error", "message" => "Email required"]);
    exit;
}

$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows == 0) {
    echo json_encode(["status" => "error", "message" => "Email not found"]);
    exit;
}

$otp = rand(100000, 999999);
$expiry = date("Y-m-d H:i:s", time() + 300);

$update = $conn->prepare("UPDATE users SET reset_token = ?, token_expiry = ? WHERE email = ?");
$update->bind_param("sss", $otp, $expiry, $email);
$update->execute();

echo json_encode([
    "status" => "success",
    "message" => "OTP generated successfully",
    "otp" => $otp  // only for testing
]);
?>
