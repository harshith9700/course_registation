<?php
require_once __DIR__ . "/../config/db.php";

require_admin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("POST method required");
}

if (!csrf_valid()) {
    http_response_code(400);
    exit("Invalid or expired form. Go back, reload the page and try again.");
}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit("Invalid course ID");
}

$stmt = $conn->prepare("DELETE FROM courses WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    $_SESSION["flash"] = "Course deleted.";
} else {
    $_SESSION["flash"] = "Course not found or deletion failed.";
}

header("Location: dashboard.php");
exit;
