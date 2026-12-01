<?php
// security.php - security settings shared by EVERY page. Include it before anything else.
// 1) Safe session cookie   2) Security headers (fixes "Missing Content-Security-Policy header")

$isHttps = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";

// ---- 1. Session cookie settings (must be set BEFORE session_start) ----
// The cookie only belongs to this folder (e.g. /~2582013/task2/), so other sites
// on the same server can't receive it.
$cookiePath = rtrim(str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"])), "/") . "/";

if (session_status() === PHP_SESSION_NONE) {
    session_name("MOVIEDB_SESSION");
    session_set_cookie_params([
        "lifetime" => 0,              // deleted when the browser closes
        "path"     => $cookiePath,
        "secure"   => $isHttps,       // only sent over HTTPS
        "httponly" => true,           // JavaScript can't read it (protects against XSS stealing it)
        "samesite" => "Strict",       // not sent with requests from other websites (extra CSRF protection)
    ]);
    ini_set("session.use_strict_mode", "1");   // reject made-up session ids
    ini_set("session.use_only_cookies", "1");  // never accept the session id in the URL
    session_start();
}

// ---- 2. Security headers ----
// Content-Security-Policy: the browser may only load scripts, styles, images and Ajax
// requests from THIS site. Injected <script> tags or inline code will not run.
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self'; "
     . "connect-src 'self'; font-src 'self'; form-action 'self'; frame-ancestors 'none'; "
     . "base-uri 'self'; object-src 'none'");
header("X-Content-Type-Options: nosniff");          // browser must trust the Content-Type we send
header("X-Frame-Options: DENY");                    // page can't be put inside a frame (clickjacking)
header("Referrer-Policy: same-origin");             // don't leak our URLs to other sites
header("Permissions-Policy: camera=(), microphone=(), geolocation=()");
if ($isHttps) {
    header("Strict-Transport-Security: max-age=31536000");   // always use HTTPS from now on
}
header_remove("X-Powered-By");                      // don't advertise the PHP version
