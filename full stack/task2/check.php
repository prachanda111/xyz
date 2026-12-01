<?php
// check.php - TEMPORARY diagnostic page. Delete it from the server once everything works.
ini_set("display_errors", 1);
error_reporting(E_ALL);
session_start();

$results = [];
function check($label, $ok, $detail = "") {
    global $results;
    $results[] = [$label, $ok, $detail];
}

// 1. PHP
check("PHP version", version_compare(PHP_VERSION, "7.4", ">="), PHP_VERSION);

// 2. Files that must be in this folder
$folder = __DIR__;
foreach (["db.php", "5cs045-task1-2582013.php", "login.php", "register.php", "logout.php", "captcha.php",
          "auth.php", "add.php", "edit.php", "delete.php", "search.php", "ajax_search.php", "index.php"] as $f) {
    check("File $f", file_exists("$folder/$f"), file_exists("$folder/$f") ? "found" : "MISSING - upload it to $folder");
}
foreach (["index.html", "index.htm"] as $f) {
    if (file_exists("$folder/$f")) {
        check("No $f in the way", false, "$f exists - the server opens it INSTEAD of index.php. Rename or delete it.");
    }
}

// 3. Sessions
$_SESSION["check_counter"] = ($_SESSION["check_counter"] ?? 0) + 1;
check("Sessions", true, "refresh this page: this number should go up -> " . $_SESSION["check_counter"]);
check("CAPTCHA code in session", isset($_SESSION["captcha"]),
      isset($_SESSION["captcha"]) ? "last code: " . $_SESSION["captcha"] : "none yet (open the login page first, then refresh this page)");

// 4. Database
$dbOk = false;
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    ob_start();
    include "$folder/db.php";
    $out = trim(ob_get_clean());
    $dbOk = isset($mysqli) && $mysqli instanceof mysqli;
    check("Database connection", $dbOk, $dbOk ? "connected" : "failed " . htmlspecialchars($out));
} catch (Throwable $e) {
    if (ob_get_level()) ob_end_clean();
    check("Database connection", false, htmlspecialchars($e->getMessage()));
}

if ($dbOk) {
    foreach (["movies", "users"] as $table) {
        try {
            $r = $mysqli->query("SELECT COUNT(*) FROM `$table`");
            $n = $r->fetch_row()[0];
            check("Table $table", true, "$n rows");
        } catch (Throwable $e) {
            check("Table $table", false, "MISSING - " . htmlspecialchars($e->getMessage()));
        }
    }
    try {
        $r = $mysqli->query("SHOW COLUMNS FROM users");
        $cols = [];
        while ($c = $r->fetch_assoc()) { $cols[] = $c["Field"]; }
        $need = ["user_id", "username", "password_hash"];
        $missing = array_diff($need, $cols);
        check("users columns", !$missing, $missing ? "missing: " . implode(", ", $missing) . " (has: " . implode(", ", $cols) . ")" : implode(", ", $cols));
    } catch (Throwable $e) { /* already reported above */ }
}

// 5. Logged in?
check("Logged in", isset($_SESSION["user_id"]),
      isset($_SESSION["user_id"]) ? "yes, as " . htmlspecialchars($_SESSION["username"] ?? "?") : "no");
?>
<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Site check</title>
<style>
body { font-family: Arial, sans-serif; background: #0f1117; color: #e6e6e6; padding: 30px; }
table { border-collapse: collapse; } td { padding: 8px 14px; border-bottom: 1px solid #333; }
.ok { color: #8ce99a; font-weight: bold; } .bad { color: #ff8787; font-weight: bold; }
</style></head><body>
<h2>Site check</h2>
<p>Folder: <?= htmlspecialchars($folder) ?></p>
<table>
<?php foreach ($results as [$label, $ok, $detail]): ?>
<tr><td><?= htmlspecialchars($label) ?></td><td class="<?= $ok ? "ok" : "bad" ?>"><?= $ok ? "OK" : "PROBLEM" ?></td><td><?= $detail ?></td></tr>
<?php endforeach; ?>
</table>
</body></html>