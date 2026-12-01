<?php
// index.php - the first page when someone opens the website.
// Not logged in -> login page.  Already logged in -> the movie list.
require_once __DIR__ . "/security.php";    // starts the session with the safe cookie settings

if (isset($_SESSION["user_id"])) {
    header("Location: 5cs045-task1-2582013.php");
} else {
    header("Location: login.php");
}
exit;
