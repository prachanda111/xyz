<?php
// edit.php - UPDATE: change an existing movie.
// The HTML is in templates/movie_form.html.twig (shared with add.php)
include "twig.php";
include "auth.php";      // only logged-in users may edit movies
include "db.php";

// 1. Get the movie id from the link (edit.php?id=3) or the hidden form field
$id = filter_input($_SERVER["REQUEST_METHOD"] === "POST" ? INPUT_POST : INPUT_GET, "id",
                   FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
if (!$id) {
    header("Location: 5cs045-task1-2582013.php");
    exit;
}

// 2. Load that movie from the database (prepared statement)
$stmt = $mysqli->prepare("SELECT movie_name, genre, price, date_release FROM movies WHERE movie_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->bind_result($name, $genre, $price, $date);   // puts the 4 columns into these variables
if (!$stmt->fetch()) {
    die("Movie not found.");
}
$stmt->close();
$originalName = $name;    // shown in the page heading
$errors = [];

// 3. The form was submitted: check it and save
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        die("Invalid form submission.");
    }

    // INPUT FILTERING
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

    // No errors -> UPDATE with a prepared statement
    if (!$errors) {
        $priceNum = (float) $price;
        $stmt = $mysqli->prepare(
            "UPDATE movies SET movie_name = ?, genre = ?, price = ?, date_release = ? WHERE movie_id = ?"
        );
        $stmt->bind_param("ssdsi", $name, $genre, $priceNum, $date, $id);
        $stmt->execute();

        header("Location: 5cs045-task1-2582013.php");
        exit;
    }
}

echo $twig->render("movie_form.html.twig", [
    "mode"          => "edit",
    "id"            => $id,
    "original_name" => $originalName,
    "errors"        => $errors,
    "movie"         => ["movie_name" => $name, "genre" => $genre, "price" => $price, "date_release" => $date],
]);
