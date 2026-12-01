<?php
// twig.php - sets up Twig once. Every page that shows HTML includes this file.
// Twig keeps the HTML (in the templates/ folder) separate from the PHP logic.

// Security headers + safe session cookie, then starts the session
require_once __DIR__ . "/security.php";

// ---- Find Composer's autoloader (vendor/autoload.php) ----
// Twig may have been installed in this folder, a parent folder or a sibling folder,
// so look in the usual places and use the first one that exists.
$autoloadPlaces = [
    __DIR__ . "/vendor/autoload.php",              // .../task2/vendor
    dirname(__DIR__) . "/vendor/autoload.php",     // .../public_html/vendor
    dirname(__DIR__, 2) . "/vendor/autoload.php",  // .../2582013/vendor (home folder)
];
// any sibling folder, e.g. .../public_html/task1/vendor
foreach (glob(dirname(__DIR__) . "/*/vendor/autoload.php") ?: [] as $found) {
    $autoloadPlaces[] = $found;
}
$autoloadPlaces[] = "/usr/share/php/Twig/autoload.php";   // Twig installed by the server admin

$autoload = null;
foreach ($autoloadPlaces as $place) {
    if (file_exists($place)) {
        $autoload = $place;
        break;
    }
}
if ($autoload === null) {
    die("Twig was not found. Looked in:<br>" . implode("<br>", array_map("htmlspecialchars", $autoloadPlaces))
        . "<br><br>Run <code>composer require twig/twig</code> inside " . htmlspecialchars(__DIR__));
}
require_once $autoload;

// CSRF token: a secret value put in every form so other websites can't submit them
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$loader = new \Twig\Loader\FilesystemLoader(__DIR__ . "/templates");
$twig   = new \Twig\Environment($loader, [
    "autoescape" => "html",   // every {{ value }} is escaped automatically - stops XSS
    "cache"      => false,    // no cache folder needed on the server
]);

// Values every template can use (header/nav needs them on every page)
$twig->addGlobal("logged_in",    isset($_SESSION["user_id"]));
$twig->addGlobal("username",     $_SESSION["username"] ?? "");
$twig->addGlobal("csrf_token",   $_SESSION["csrf_token"]);
$twig->addGlobal("current_page", basename($_SERVER["SCRIPT_NAME"]));
