<?php
require_once __DIR__ . "/../db.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "student") {
    json_response(["success" => false, "message" => "Login required"], 401);
}

$user_id = (int) $_SESSION["user_id"];

$stmt = $conn->prepare(
    "SELECT c.id AS course_id, c.title, c.duration, c.fee, e.status, e.enrollment_date
     FROM enrollments e
     JOIN courses c ON e.course_id = c.id
     WHERE e.user_id = ?
     ORDER BY e.enrollment_date DESC"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
foreach ($rows as &$r) {
    $r["course_id"] = (int) $r["course_id"];
    $r["fee"] = (float) $r["fee"];
}
unset($r);

json_response([
    "success" => true,
    "student" => $_SESSION["name"],
    "courses" => $rows
]);
