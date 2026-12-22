<?php
require_once __DIR__ . "/../db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    json_response(["success" => false, "message" => "Invalid request"], 405);
}

$email    = strtolower(trim($_POST["email"] ?? ""));
$password = $_POST["password"] ?? "";

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === "") {
    json_response(["success" => false, "message" => "Enter valid email and password"], 422);
}

$stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
if (!$stmt) {
    error_log("login prepare failed: " . $conn->error);
    json_response(["success" => false, "message" => "Database error"], 500);
}

$stmt->bind_param("s", $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// One message for "no such account" and "wrong password" so emails can't be probed.
if (!$user || !password_verify($password, $user["password"])) {
    json_response(["success" => false, "message" => "Incorrect email or password"], 401);
}

session_regenerate_id(true);

$_SESSION["user_id"] = (int) $user["id"];
$_SESSION["name"]    = $user["name"];
$_SESSION["role"]    = $user["role"];

json_response([
    "success" => true,
    "message" => "Login successful",
    "user" => [
        "id"    => (int) $user["id"],
        "name"  => $user["name"],
        "email" => $user["email"],
        "role"  => $user["role"]
    ]
]);
