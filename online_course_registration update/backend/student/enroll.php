<?php
require_once __DIR__ . "/../db.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "student") {
    json_response(["success" => false, "message" => "Please sign in as a student to enrol."], 401);
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    json_response(["success" => false, "message" => "POST method required"], 405);
}

$course_id = filter_input(INPUT_POST, "course_id", FILTER_VALIDATE_INT);
if (!$course_id) {
    json_response(["success" => false, "message" => "Invalid course"], 422);
}

$check = $conn->prepare("SELECT id FROM courses WHERE id = ?");
$check->bind_param("i", $course_id);
$check->execute();
if (!$check->get_result()->fetch_assoc()) {
    json_response(["success" => false, "message" => "Course not found"], 404);
}
$check->close();

$user_id = (int) $_SESSION["user_id"];
$stmt = $conn->prepare("INSERT INTO enrollments (user_id, course_id) VALUES (?, ?)");
$stmt->bind_param("ii", $user_id, $course_id);

if ($stmt->execute()) {
    json_response([
        "success" => true,
        "message" => "Enrolment submitted. It is waiting for admin approval.",
        "status"  => "Pending"
    ]);
}

if ($stmt->errno === 1062) {
    json_response(["success" => false, "message" => "You are already enrolled in this course"], 409);
}

error_log("enroll failed: " . $stmt->error);
json_response(["success" => false, "message" => "Enrolment failed. Please try again."], 500);
