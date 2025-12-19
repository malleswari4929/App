<?php
// Database credentials
$host = "localhost";
$user = "root";
$pass = "";  // XAMPP uses empty password
$dbname = "App";

// Database connection
$conn = new mysqli($host, $user, $pass, $dbname);

// Check connection
if ($conn->connect_error) {
    die(json_encode([
        "status" => "error",
        "message" => "Database Connection Failed: " . $conn->connect_error
    ]));
}
?>
