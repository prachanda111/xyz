<?php
// login.php - log in. Checks the CAPTCHA, then the username and the hashed password.
// The HTML is in templates/login.html.twig
include "twig.php";
include "db.php";

if (isset($_SESSION["user_id"])) {                 // already logged in
    header("Location: 5cs045-task1-2582013.php");
    exit;
}

$error    = "";
$username = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        die("Invalid form submission.");
    }

    // INPUT FILTERING
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $typed    = strtoupper(trim($_POST["captcha"] ?? ""));

    // CAPTCHA: compare with the code captcha.php saved, then throw it away (one use only)
    $expected = $_SESSION["captcha"] ?? "";
    unset($_SESSION["captcha"]);

    if ($expected === "" || !hash_equals($expected, $typed)) {
        $error = "The CAPTCHA code was wrong. Please try again.";
    } elseif (!preg_match("/^[A-Za-z0-9_]{3,30}$/", $username) || $password === "") {
        $error = "Invalid username or password.";
    } else {
        $stmt = $mysqli->prepare("SELECT user_id, password_hash FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->bind_result($userId, $hash);
        $found = $stmt->fetch();
        $stmt->close();

        // password_verify() checks the typed password against the stored hash
        if ($found && password_verify($password, $hash)) {
            session_regenerate_id(true);           // new session id stops "session fixation" attacks
            $_SESSION["user_id"]  = $userId;
            $_SESSION["username"] = $username;
            header("Location: 5cs045-task1-2582013.php");
            exit;
        }
        // Same message whether the username or the password was wrong, so attackers learn nothing
        $error = "Invalid username or password.";
    }
}

echo $twig->render("login.html.twig", [
    "error"           => $error,
    "form_username"   => $username,
    "just_registered" => isset($_GET["registered"]),
]);
