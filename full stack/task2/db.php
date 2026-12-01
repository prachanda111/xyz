<?php
// db.php - database connection, included by every page.
$mysqli = new mysqli("localhost", "2582013", "University1033", "db2582013");

if ($mysqli->connect_errno) {
    die("Failed to connect to MySQL: " . $mysqli->connect_error);
}
$mysqli->set_charset("utf8mb4");

// e() = escape text before printing it into HTML (output escaping - stops XSS)
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}