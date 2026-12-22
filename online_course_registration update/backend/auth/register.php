<?php
require_once __DIR__ . "/../db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    json_response(["success" => false, "message" => "Invalid request"], 405);
}

$name     = trim($_POST["name"] ?? "");
$email    = strtolower(trim($_POST["email"] ?? ""));
$password = $_POST["password"] ?? "";

if (
    $name === "" || text_len($name) > 100 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150 ||
    strlen($password) < 8
) {
    json_response([
        "success" => false,
        "message" => "Enter valid details. Password must contain at least 8 characters."
    ], 422);
}

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
if (!$stmt) {
    error_log("register prepare failed: " . $conn->error);
    json_response(["success" => false, "message" => "Database error"], 500);
}

$stmt->bind_param("sss", $name, $email, $hash);

if ($stmt->execute()) {
    json_response(["success" => true, "message" => "Registration successful"]);
}

if ($stmt->errno === 1062) { // duplicate key on UNIQUE(email)
    json_response(["success" => false, "message" => "Email already registered"], 409);
}

error_log("register failed: " . $stmt->error);
json_response(["success" => false, "message" => "Registration failed. Please try again."], 500);
