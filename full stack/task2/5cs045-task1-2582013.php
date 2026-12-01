<?php
// 5cs045-task1-2582013.php - READ: shows every movie in the database.
// The HTML is in templates/movies.html.twig
include "twig.php";
include "auth.php";      // must be logged in to see this page - otherwise sent to login.php
include "db.php";

$result = $mysqli->query("SELECT * FROM movies ORDER BY movie_name");
if (!$result) {
    die("Query failed: " . $mysqli->error);
}

$movies = [];
while ($row = $result->fetch_assoc()) {
    // CSS class for the coloured genre badge, e.g. "Sci-Fi" -> "scifi"
    $row["genre_class"] = preg_replace("/[^a-z]/", "", strtolower($row["genre"]));
    $movies[] = $row;
}

echo $twig->render("movies.html.twig", [
    "movies" => $movies,
]);
