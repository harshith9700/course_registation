<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/_course_input.php";

require_admin();

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit("Invalid course ID");
}

$stmt = $conn->prepare("SELECT * FROM courses WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$course) {
    http_response_code(404);
    exit("Course not found");
}

$course["description"] = (string) $course["description"];
$course["lessons"]     = (string) $course["lessons"];

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!csrf_valid()) {
        http_response_code(400);
        exit("Invalid or expired form. Go back, reload the page and try again.");
    }

    [$data, $error] = read_course_input();
    $course = array_merge($course, $data); // keep what the admin typed if something fails

    if ($error !== "") {
        $message = $error;
    } else {
        $update = $conn->prepare(
            "UPDATE courses
             SET title = ?, description = ?, category = ?, level = ?, duration = ?, fee = ?, lessons = ?
             WHERE id = ?"
        );
        $update->bind_param(
            "sssssdsi",
            $data["title"], $data["description"], $data["category"], $data["level"],
            $data["duration"], $data["fee"], $data["lessons"], $id
        );

        if ($update->execute()) {
            $_SESSION["flash"] = "Course updated.";
            header("Location: dashboard.php");
            exit;
        }

        $message = $update->errno === 1062
            ? "Another course already uses this title."
            : "Update failed.";
    }
}

$submitLabel = "Update Course";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Course</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>
<div class="wrap">
    <h1>Edit Course</h1>
    <?php if ($message !== "") { ?>
        <p class="msg err"><?php echo e($message); ?></p>
    <?php } ?>
    <?php require __DIR__ . "/_course_form.php"; ?>
</div>
</body>
</html>
