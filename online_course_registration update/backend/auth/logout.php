<?php
require_once __DIR__ . "/../db.php";

$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $p = session_get_cookie_params();
    setcookie(session_name(), "", time() - 42000, $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
}

session_destroy();

// fetch() callers get JSON; a plain browser visit is sent back to the site.
$wantsJson = ($_SERVER["REQUEST_METHOD"] === "POST")
    || stripos($_SERVER["HTTP_ACCEPT"] ?? "", "application/json") !== false;

if ($wantsJson) {
    json_response(["success" => true, "message" => "Logged out"]);
}

header("Location: ../../frontend/index.html");
exit;
