<?php
require_once __DIR__ . "/../db.php";

$result = $conn->query(
    "SELECT id, title, description, category, level, duration, fee, lessons
     FROM courses ORDER BY id"
);

if (!$result) {
    error_log("courses query failed: " . $conn->error);
    json_response(["success" => false, "message" => "Could not load courses"], 500);
}

$courses = [];
while ($row = $result->fetch_assoc()) {
    $lessons = preg_split('/\R/', (string) $row["lessons"]);
    $courses[] = [
        "id"          => (int) $row["id"],
        "title"       => $row["title"],
        "description" => (string) $row["description"],
        "category"    => $row["category"],
        "level"       => $row["level"],
        "duration"    => $row["duration"],
        "fee"         => (float) $row["fee"],
        "lessons"     => array_values(array_filter(array_map("trim", $lessons), "strlen"))
    ];
}

json_response(["success" => true, "courses" => $courses]);
