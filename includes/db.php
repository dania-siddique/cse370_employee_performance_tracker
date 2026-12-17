<?php
/*
 * Database connection + three small helpers so pages never build SQL
 * by gluing user input into strings (that is how SQL injection happens).
 */

require_once __DIR__ . '/../config.php';

// Make mysqli throw exceptions instead of silently returning false.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
    // Make SQL's CURDATE()/NOW() use the same timezone as PHP's date().
    $conn->query("SET time_zone = '" . date('P') . "'");
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    exit('Could not connect to the database. Check config.php and that MySQL is running, '
       . 'and that database/schema.sql has been imported.');
}

/**
 * Run a prepared statement and return the mysqli_stmt.
 * $types is the bind_param type string: i = int, d = decimal, s = string.
 * Example: db_query('SELECT * FROM employee WHERE employee_id = ?', 'i', [$id]);
 */
function db_query(string $sql, string $types = '', array $params = []): mysqli_stmt
{
    global $conn;
    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

/** All rows as an array of associative arrays. */
function db_all(string $sql, string $types = '', array $params = []): array
{
    return db_query($sql, $types, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** The first row, or null when nothing matched. */
function db_one(string $sql, string $types = '', array $params = []): ?array
{
    $row = db_query($sql, $types, $params)->get_result()->fetch_assoc();
    return $row ?: null;
}

/** For INSERT / UPDATE / DELETE: returns the number of affected rows. */
function db_exec(string $sql, string $types = '', array $params = []): int
{
    return db_query($sql, $types, $params)->affected_rows;
}
