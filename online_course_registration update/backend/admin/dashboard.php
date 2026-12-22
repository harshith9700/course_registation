<?php
require_once __DIR__ . "/../config/db.php";

require_admin();

$flash = $_SESSION["flash"] ?? "";
unset($_SESSION["flash"]);

$students    = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role = 'student'")->fetch_assoc();
$courseCount = $conn->query("SELECT COUNT(*) AS total FROM courses")->fetch_assoc();
$enrolCount  = $conn->query("SELECT COUNT(*) AS total FROM enrollments")->fetch_assoc();
$pending     = $conn->query("SELECT COUNT(*) AS total FROM enrollments WHERE status = 'Pending'")->fetch_assoc();

$courses = $conn->query("SELECT * FROM courses ORDER BY id DESC");

$enrolments = $conn->query(
    "SELECT e.id, e.status, e.enrollment_date, u.name AS student, u.email, c.title
     FROM enrollments e
     JOIN users u ON u.id = e.user_id
     JOIN courses c ON c.id = e.course_id
     ORDER BY e.status = 'Pending' DESC, e.enrollment_date DESC"
);

$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>
<div class="wrap">

    <div class="top">
        <h1>Admin Dashboard</h1>
        <div class="nav">
            <a href="add_course.php">+ Add Course</a>
            <a href="../../frontend/index.html">View site</a>
            <a href="../auth/logout.php">Logout</a>
        </div>
    </div>

    <?php if ($flash !== "") { ?>
        <p class="msg"><?php echo e($flash); ?></p>
    <?php } ?>

    <div class="stats">
        <div class="stat"><b><?php echo (int) $students["total"]; ?></b>Students</div>
        <div class="stat"><b><?php echo (int) $courseCount["total"]; ?></b>Courses</div>
        <div class="stat"><b><?php echo (int) $enrolCount["total"]; ?></b>Enrolments</div>
        <div class="stat"><b><?php echo (int) $pending["total"]; ?></b>Pending approval</div>
    </div>

    <h2>Enrolments</h2>
    <table>
        <tr><th>#</th><th>Student</th><th>Course</th><th>Date</th><th>Status</th><th>Action</th></tr>
        <?php if ($enrolments && $enrolments->num_rows) {
            while ($row = $enrolments->fetch_assoc()) { ?>
            <tr>
                <td><?php echo (int) $row["id"]; ?></td>
                <td><?php echo e($row["student"]); ?><br><small><?php echo e($row["email"]); ?></small></td>
                <td><?php echo e($row["title"]); ?></td>
                <td><?php echo e($row["enrollment_date"]); ?></td>
                <td><span class="badge <?php echo e($row["status"]); ?>"><?php echo e($row["status"]); ?></span></td>
                <td>
                    <?php foreach (["Approved" => "", "Rejected" => "red"] as $st => $cls) {
                        if ($row["status"] === $st) { continue; } ?>
                        <form class="inline" method="POST" action="update_enrollment.php">
                            <input type="hidden" name="csrf_token" value="<?php echo e($token); ?>">
                            <input type="hidden" name="id" value="<?php echo (int) $row["id"]; ?>">
                            <input type="hidden" name="status" value="<?php echo e($st); ?>">
                            <button class="<?php echo $cls; ?>" type="submit"><?php echo $st === "Approved" ? "Approve" : "Reject"; ?></button>
                        </form>
                    <?php } ?>
                </td>
            </tr>
        <?php } } else { ?>
            <tr><td colspan="6">No enrolments yet.</td></tr>
        <?php } ?>
    </table>

    <h2>Courses</h2>
    <table>
        <tr><th>ID</th><th>Course</th><th>Category</th><th>Duration</th><th>Fee (₹)</th><th>Actions</th></tr>
        <?php if ($courses && $courses->num_rows) {
            while ($row = $courses->fetch_assoc()) { ?>
            <tr>
                <td><?php echo (int) $row["id"]; ?></td>
                <td><?php echo e($row["title"]); ?></td>
                <td><?php echo e($row["category"]); ?> · <?php echo e($row["level"]); ?></td>
                <td><?php echo e($row["duration"]); ?></td>
                <td><?php echo e(number_format((float) $row["fee"], 2)); ?></td>
                <td>
                    <a class="btn gray" href="edit_course.php?id=<?php echo (int) $row["id"]; ?>">Edit</a>
                    <form class="inline" method="POST" action="delete_course.php"
                          onsubmit="return confirm('Delete this course and all its enrolments?');">
                        <input type="hidden" name="csrf_token" value="<?php echo e($token); ?>">
                        <input type="hidden" name="id" value="<?php echo (int) $row["id"]; ?>">
                        <button class="red" type="submit">Delete</button>
                    </form>
                </td>
            </tr>
        <?php } } else { ?>
            <tr><td colspan="6">No courses yet. <a href="add_course.php">Add one</a>.</td></tr>
        <?php } ?>
    </table>

</div>
</body>
</html>
