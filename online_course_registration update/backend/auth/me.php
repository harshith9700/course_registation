<?php
// Tells the front end who (if anyone) is signed in on the server.
require_once __DIR__ . "/../db.php";

if (!isset($_SESSION["user_id"])) {
    json_response(["success" => true, "user" => null]);
}

$stmt = $conn->prepare("SELECT id, name, email, role FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION["user_id"]);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) { // account was deleted while the session was alive
    $_SESSION = [];
    session_destroy();
    json_response(["success" => true, "user" => null]);
}

$user["id"] = (int) $user["id"];
json_response(["success" => true, "user" => $user]);
