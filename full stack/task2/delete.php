<?php
// delete.php - DELETE: remove a movie.
// Clicking "Delete" only shows an "Are you sure?" page (templates/delete.html.twig). The movie is removed
// only when that form is submitted (POST + CSRF token), so a link alone can't delete anything.
include "twig.php";
include "auth.php";      // only logged-in users may delete movies
include "db.php";

// 1. Get the movie id from the link (delete.php?id=3) or the hidden form field
$id = filter_input($_SERVER["REQUEST_METHOD"] === "POST" ? INPUT_POST : INPUT_GET, "id",
                   FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
if (!$id) {
    header("Location: 5cs045-task1-2582013.php");
    exit;
}

// 2. Load the movie so we can show its name
$stmt = $mysqli->prepare("SELECT movie_name, genre, date_release FROM movies WHERE movie_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->bind_result($name, $genre, $date);
if (!$stmt->fetch()) {
    die("Movie not found.");
}
$stmt->close();

// 3. "Yes, delete it" was clicked: check the token and delete
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        die("Invalid form submission.");
    }

    $stmt = $mysqli->prepare("DELETE FROM movies WHERE movie_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    header("Location: 5cs045-task1-2582013.php");
    exit;
}

echo $twig->render("delete.html.twig", [
    "id"    => $id,
    "movie" => ["movie_name" => $name, "genre" => $genre, "date_release" => $date],
]);
