<?php
// Shared form body for add_course.php and edit_course.php.
// Expects $course (array) and uses the CSRF token of the session.
$categories = ["Development", "Data", "Design", "Business"];
$levels     = ["Beginner", "Intermediate", "Advanced", "All levels"];
?>
<form method="POST" class="card">
    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">

    <label for="title">Course title</label>
    <input id="title" type="text" name="title" maxlength="150" required value="<?php echo e($course["title"]); ?>">

    <label for="description">Description</label>
    <textarea id="description" name="description"><?php echo e($course["description"]); ?></textarea>

    <label for="category">Category</label>
    <select id="category" name="category">
        <?php foreach ($categories as $c) { ?>
            <option <?php echo $course["category"] === $c ? "selected" : ""; ?>><?php echo e($c); ?></option>
        <?php } ?>
    </select>

    <label for="level">Level</label>
    <select id="level" name="level">
        <?php foreach ($levels as $l) { ?>
            <option <?php echo $course["level"] === $l ? "selected" : ""; ?>><?php echo e($l); ?></option>
        <?php } ?>
    </select>

    <label for="duration">Duration</label>
    <input id="duration" type="text" name="duration" maxlength="50" required placeholder="e.g. 8 weeks" value="<?php echo e($course["duration"]); ?>">

    <label for="fee">Course fee (₹)</label>
    <input id="fee" type="number" name="fee" min="0" max="99999999" step="0.01" required value="<?php echo e($course["fee"]); ?>">

    <label for="lessons">Lessons</label>
    <textarea id="lessons" name="lessons" placeholder="One lesson title per line"><?php echo e($course["lessons"]); ?></textarea>
    <div class="hint">One lesson title per line. They appear on the course page.</div>

    <p><button type="submit"><?php echo e($submitLabel); ?></button>
       <a class="btn gray" href="dashboard.php">Cancel</a></p>
</form>
