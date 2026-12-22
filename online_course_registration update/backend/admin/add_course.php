<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/_course_input.php";

require_admin();

$message = "";
$isError = false;
$course  = ["title" => "", "description" => "", "category" => "Development",
            "level" => "Beginner", "duration" => "", "fee" => "", "lessons" => ""];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!csrf_valid()) {
        http_response_code(400);
        exit("Invalid or expired form. Go back, reload the page and try again.");
    }

    [$data, $error] = read_course_input();
    $course = array_merge($course, $data);

    if ($error !== "") {
        $message = $error;
        $isError = true;
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO courses (title, description, category, level, duration, fee, lessons)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            "sssssds",
            $data["title"], $data["description"], $data["category"], $data["level"],
            $data["duration"], $data["fee"], $data["lessons"]
        );

        if ($stmt->execute()) {
            $_SESSION["flash"] = "Course added successfully!";
            header("Location: dashboard.php");
            exit;
        }

        $message = $stmt->errno === 1062
            ? "A course with this title already exists."
            : "Failed to add course.";
        $isError = true;
    }
}

$submitLabel = "Add Course";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add Course</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>
<div class="wrap">
    <h1>Add New Course</h1>
    <?php if ($message !== "") { ?>
        <p class="msg <?php echo $isError ? "err" : ""; ?>"><?php echo e($message); ?></p>
    <?php } ?>
    <?php require __DIR__ . "/_course_form.php"; ?>
</div>
</body>
</html>
