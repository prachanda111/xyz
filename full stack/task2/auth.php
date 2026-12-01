<?php
// auth.php - SESSIONS PROTECT PAGES.
// Put  include "auth.php";  at the top of any page that only logged-in users may open.
require_once __DIR__ . "/security.php";    // makes sure the session is started (safe cookie settings)

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");     // not logged in -> send to the login page
    exit;
}
