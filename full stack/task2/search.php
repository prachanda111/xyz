<?php
// search.php - SEARCH on several criteria at the same time
// (e.g. genre = sci-fi AND year = 2014 AND max price £9).
// The HTML is in templates/search.html.twig
include "twig.php";
include "auth.php";      // must be logged in to see this page - otherwise sent to login.php
include "db.php";

// ---- INPUT FILTERING: read every search box (all are optional) ----
$q        = trim($_GET["q"] ?? "");
$genre    = trim($_GET["genre"] ?? "");
$year     = filter_input(INPUT_GET, "year", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1888, "max_range" => 2100]]);
$minPrice = filter_input(INPUT_GET, "min_price", FILTER_VALIDATE_FLOAT);
$maxPrice = filter_input(INPUT_GET, "max_price", FILTER_VALIDATE_FLOAT);
$sort     = $_GET["sort"] ?? "name";

$q     = substr($q, 0, 100);
$genre = substr($genre, 0, 30);

$hasMin = ($minPrice !== null && $minPrice !== false);
$hasMax = ($maxPrice !== null && $maxPrice !== false);

// ---- Build the SQL from whichever boxes were filled in ----
$where  = [];
$types  = "";     // bind_param letters: s = string, i = integer, d = decimal
$params = [];

if ($q !== "") {
    $where[]  = "movie_name LIKE ?";
    $types   .= "s";
    $params[] = "%" . addcslashes($q, "%_\\") . "%";
}
if ($genre !== "") {
    $where[]  = "genre = ?";
    $types   .= "s";
    $params[] = $genre;
}
if ($year) {
    $where[]  = "YEAR(date_release) = ?";
    $types   .= "i";
    $params[] = $year;
}
if ($hasMin) {
    $where[]  = "price >= ?";
    $types   .= "d";
    $params[] = $minPrice;
}
if ($hasMax) {
    $where[]  = "price <= ?";
    $types   .= "d";
    $params[] = $maxPrice;
}

// ORDER BY can't use ?, so only these exact values are allowed (whitelist)
$sortOptions = [
    "name"       => ["Title A-Z", "movie_name ASC"],
    "newest"     => ["Newest first", "date_release DESC"],
    "oldest"     => ["Oldest first", "date_release ASC"],
    "price_low"  => ["Price: low to high", "price ASC"],
    "price_high" => ["Price: high to low", "price DESC"],
];
if (!isset($sortOptions[$sort])) {
    $sort = "name";
}

$sql = "SELECT movie_id, movie_name, genre, price, date_release FROM movies";
if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);    // AND = all criteria at the same time
}
$sql .= " ORDER BY " . $sortOptions[$sort][1];

// Prepared statement - the user's text is never put straight into the SQL
$stmt = $mysqli->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$stmt->bind_result($mId, $mName, $mGenre, $mPrice, $mDate);
$movies = [];
while ($stmt->fetch()) {
    $movies[] = [
        "movie_id"     => $mId,
        "movie_name"   => $mName,
        "genre"        => $mGenre,
        "genre_class"  => preg_replace("/[^a-z]/", "", strtolower($mGenre)),   // CSS class for the badge
        "price"        => $mPrice,
        "date_release" => $mDate,
    ];
}
$stmt->close();

// Genres for the dropdown
$genres = [];
$res = $mysqli->query("SELECT DISTINCT genre FROM movies ORDER BY genre");
while ($row = $res->fetch_assoc()) {
    $genres[] = $row["genre"];
}

// Sort dropdown only needs the labels: ["name" => "Title A-Z", ...]
$sortLabels = [];
foreach ($sortOptions as $value => $option) {
    $sortLabels[$value] = $option[0];
}

echo $twig->render("search.html.twig", [
    "q"            => $q,
    "genre"        => $genre,
    "year"         => $year ?: "",
    "min_price"    => $hasMin ? $minPrice : "",
    "max_price"    => $hasMax ? $maxPrice : "",
    "sort"         => $sort,
    "sort_options" => $sortLabels,
    "genres"       => $genres,
    "movies"       => $movies,
    "searching"    => (bool) $where,
]);
