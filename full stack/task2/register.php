<?php
// register.php - create an account.
// The password is stored with password_hash() (bcrypt) - never as plain text.
// The HTML is in templates/register.html.twig
include "twig.php";
include "db.php";

if (isset($_SESSION["user_id"])) {
    header("Location: 5cs045-task1-2582013.php");
    exit;
}

$errors   = [];
$username = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        die("Invalid form submission.");
    }

    // INPUT FILTERING
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm  = $_POST["confirm"] ?? "";
    $typed    = strtoupper(trim($_POST["captcha"] ?? ""));

    $expected = $_SESSION["captcha"] ?? "";
    unset($_SESSION["captcha"]);

    if ($expected === "" || !hash_equals($expected, $typed)) {
        $errors[] = "The CAPTCHA code was wrong.";
    }
    if (!preg_match("/^[A-Za-z0-9_]{3,30}$/", $username)) {
        $errors[] = "Username must be 3-30 letters, numbers or underscores.";
    }
    if (strlen($password) < 8 || strlen($password) > 72) {
        $errors[] = "Password must be 8-72 characters.";
    }
    if ($password !== $confirm) {
        $errors[] = "The two passwords don't match.";
    }

    // Is the username already taken?
    if (!$errors) {
        $stmt = $mysqli->prepare("SELECT user_id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errors[] = "That username is already taken.";
        }
        $stmt->close();
    }

    // All good: save the user with a HASHED password
    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $mysqli->prepare("INSERT INTO users (username, password_hash) VALUES (?, ?)");
        $stmt->bind_param("ss", $username, $hash);
        $stmt->execute();

        header("Location: login.php?registered=1");
        exit;
    }
}

echo $twig->render("register.html.twig", [
    "errors"        => $errors,
    "form_username" => $username,
]);
