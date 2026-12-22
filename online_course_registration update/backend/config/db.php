<?php
/*
 * Central database + session bootstrap. Every backend script includes this
 * file (directly or through backend/db.php), so keep it free of any output
 * and of a closing "?>" tag.
 *
 * Override credentials with environment variables if needed:
 *   DB_HOST, DB_USER, DB_PASS, DB_NAME
 */

// Make mysqli behave the same on every PHP version (8.1+ throws by default).
mysqli_report(MYSQLI_REPORT_OFF);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        "lifetime" => 0,
        "path"     => "/",
        "httponly" => true,
        "samesite" => "Lax",
    ]);
    session_start();
}

/** Send a JSON response and stop. */
function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($data);
    exit;
}

/** HTML-escape helper. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

/** Character length of a UTF-8 string (works even without the mbstring extension). */
function text_len(string $s): int
{
    return function_exists("mb_strlen")
        ? mb_strlen($s, "UTF-8")
        : (int) preg_match_all("/./us", $s);
}

/** CSRF token for HTML forms (admin pages). */
function csrf_token(): string
{
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf"];
}

function csrf_valid(): bool
{
    $sent = $_POST["csrf_token"] ?? "";
    return is_string($sent)
        && isset($_SESSION["csrf"])
        && hash_equals($_SESSION["csrf"], $sent);
}

/** Stop with 403 unless the current session belongs to an admin. */
function require_admin(): void
{
    if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
        http_response_code(403);
        exit("Admin access required. Please sign in with an admin account.");
    }
}

$conn = @new mysqli(
    getenv("DB_HOST") ?: "localhost",
    getenv("DB_USER") ?: "root",
    getenv("DB_PASS") !== false ? getenv("DB_PASS") : "",
    getenv("DB_NAME") ?: "online_course_db"
);

if ($conn->connect_error) {
    error_log("DB connection failed: " . $conn->connect_error);
    json_response(["success" => false, "message" => "Database connection failed"], 500);
}

$conn->set_charset("utf8mb4");
