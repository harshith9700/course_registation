<?php
// Setup check only - DELETE this file before putting the site online.
require_once __DIR__ . "/db.php";

header("Content-Type: text/plain; charset=utf-8");
echo "MySQL Database Connected Successfully!\n";

foreach (["users", "courses", "enrollments"] as $table) {
    $r = $conn->query("SELECT COUNT(*) AS n FROM `$table`");
    echo $r ? "$table: " . $r->fetch_assoc()["n"] . " rows\n" : "$table: MISSING (import database/online_course_db.sql)\n";
}
