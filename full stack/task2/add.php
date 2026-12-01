<?php
// add.php - CREATE: add a new movie.
// The HTML is in templates/movie_form.html.twig (shared with edit.php)
include "twig.php";      // starts the session and makes the CSRF token
include "auth.php";      // only logged-in users may add movies
include "db.php";

$errors = [];
$name = $genre = $price = $date = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Check the CSRF token
    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        die("Invalid form submission.");
    }

    // INPUT FILTERING: clean and check every field
    $name  = trim($_POST["movie_name"] ?? "");
    $genre = trim($_POST["genre"] ?? "");
    $price = trim($_POST["price"] ?? "");
    $date  = trim($_POST["date_release"] ?? "");

    if ($name === "" || strlen($name) > 100) {
        $errors["movie_name"] = "Movie name is required (max 100 characters).";
    } elseif (!preg_match("/^[\p{L}\p{N} '’:,.!?&()\-]+$/u", $name)) {
        $errors["movie_name"] = "Movie name contains characters that aren't allowed.";
    }
    if (!preg_match("/^[A-Za-z][A-Za-z \-]{1,29}$/", $genre)) {
        $errors["genre"] = "Genre must be 2-30 letters.";
    }
    if (filter_var($price, FILTER_VALIDATE_FLOAT) === false || $price < 0 || $price > 999.99) {
        $errors["price"] = "Price must be a number between 0 and 999.99.";
    }
    $d = DateTime::createFromFormat("!Y-m-d", $date);
    if (!$d || $d->format("Y-m-d") !== $date) {
        $errors["date_release"] = "Enter a valid release date.";
    }

    // No errors -> save with a PREPARED STATEMENT (stops SQL injection)
    if (!$errors) {
        $priceNum = (float) $price;
        $stmt = $mysqli->prepare("INSERT INTO movies (movie_name, genre, price, date_release) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssds", $name, $genre, $priceNum, $date);
        $stmt->execute();

        header("Location: 5cs045-task1-2582013.php");
        exit;
    }
}

echo $twig->render("movie_form.html.twig", [
    "mode"   => "add",
    "errors" => $errors,
    "movie"  => ["movie_name" => $name, "genre" => $genre, "price" => $price, "date_release" => $date],
]);
