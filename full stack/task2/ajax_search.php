<?php
// ajax_search.php?term=inc - AJAX endpoint for the search autocomplete.
// Returns up to 8 matching movies as JSON. Names that START with the text come first.
require_once __DIR__ . "/security.php";    // starts the session with the safe cookie settings
header("Content-Type: application/json; charset=utf-8");

// SESSIONS PROTECT THIS PAGE TOO: only logged-in users get movie data
if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    echo "[]";
    exit;
}

include "db.php";

$term = substr(trim($_GET["term"] ?? ""), 0, 50);
if ($term === "") {
    echo "[]";
    exit;
}

$like     = addcslashes($term, "%_\\");
$contains = "%" . $like . "%";
$starts   = $like . "%";

$stmt = $mysqli->prepare(
    "SELECT movie_name, genre, YEAR(date_release)
       FROM movies
      WHERE movie_name LIKE ?
      ORDER BY (movie_name LIKE ?) DESC, movie_name
      LIMIT 8"
);
$stmt->bind_param("ss", $contains, $starts);
$stmt->execute();
$stmt->bind_result($name, $genre, $year);

$results = [];
while ($stmt->fetch()) {
    $results[] = ["movie_name" => $name, "genre" => $genre, "year" => (int) $year];
}

// JSON_HEX_* flags turn < > & ' " into safe codes
echo json_encode($results, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
