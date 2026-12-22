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

$id     = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
$status = $_POST["status"] ?? "";

if (!$id || !in_array($status, ["Pending", "Approved", "Rejected"], true)) {
    http_response_code(400);
    exit("Invalid request");
}

$stmt = $conn->prepare("UPDATE enrollments SET status = ? WHERE id = ?");
$stmt->bind_param("si", $status, $id);
$stmt->execute();

$_SESSION["flash"] = "Enrolment #$id marked $status.";
header("Location: dashboard.php");
exit;
