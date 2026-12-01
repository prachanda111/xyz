<?php
// logout.php - ends the session. Only works as a POST with the CSRF token,
// so another website can't log you out with a hidden link.
require_once __DIR__ . "/security.php";    // starts the session with the safe cookie settings

if ($_SERVER["REQUEST_METHOD"] === "POST"
    && hash_equals($_SESSION["csrf_token"] ?? "", $_POST["csrf_token"] ?? "")) {
    $_SESSION = [];                 // forget who was logged in
    session_regenerate_id(true);    // throw away the old session id
}
header("Location: login.php");
exit;
