<?php
// Shared validation for add_course.php and edit_course.php.
// Returns [$data, $error]. $data is the cleaned course array.
function read_course_input(): array
{
    $categories = ["Development", "Data", "Design", "Business"];
    $levels     = ["Beginner", "Intermediate", "Advanced", "All levels"];

    $data = [
        "title"       => trim($_POST["title"] ?? ""),
        "description" => trim($_POST["description"] ?? ""),
        "category"    => trim($_POST["category"] ?? ""),
        "level"       => trim($_POST["level"] ?? ""),
        "duration"    => trim($_POST["duration"] ?? ""),
        "fee"         => filter_var($_POST["fee"] ?? null, FILTER_VALIDATE_FLOAT),
        "lessons"     => trim(str_replace("\r", "", $_POST["lessons"] ?? "")),
    ];

    if (
        $data["title"] === "" || text_len($data["title"]) > 150 ||
        $data["duration"] === "" || text_len($data["duration"]) > 50 ||
        $data["fee"] === false || $data["fee"] === null ||
        $data["fee"] < 0 || $data["fee"] > 99999999 ||
        !in_array($data["category"], $categories, true) ||
        !in_array($data["level"], $levels, true)
    ) {
        return [$data, "Please enter valid course details."];
    }

    return [$data, ""];
}
