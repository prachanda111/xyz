<?php
// captcha.php - makes a random 5-character code and draws it as an image.
// The code is saved in the session; login.php and register.php check what the user typed.
// Drawn as SVG, so it works on any server (no GD image library needed).
//
// IMPORTANT: nothing (not even a blank line or space) may come before "<?php" above,
// otherwise the browser receives broken image data.

// Catch anything PHP prints by accident (warnings, notices) so it can't corrupt the image.
ob_start();
ini_set("display_errors", "0");

require_once __DIR__ . "/security.php";    // starts the session with the safe cookie settings

// Random number helper: random_int() is PHP 7+, fall back to mt_rand() on older servers.
function rnd($min, $max) {
    return function_exists("random_int") ? random_int($min, $max) : mt_rand($min, $max);
}

$chars = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789";     // no 0/O or 1/I, they look alike
$code  = "";
for ($i = 0; $i < 5; $i++) {
    $code .= $chars[rnd(0, strlen($chars) - 1)];
}
$_SESSION["captcha"] = $code;

$w = 160;
$h = 50;
$svg  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
$svg .= '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '">';
$svg .= '<rect width="' . $w . '" height="' . $h . '" fill="#f5f5f0"/>';

// Random lines and dots make it harder for bots to read
for ($i = 0; $i < 7; $i++) {
    $svg .= sprintf('<line x1="%d" y1="%d" x2="%d" y2="%d" stroke="rgb(%d,%d,%d)" stroke-width="1.5"/>',
        rnd(0, $w), rnd(0, $h), rnd(0, $w), rnd(0, $h),
        rnd(120, 200), rnd(120, 200), rnd(120, 200));
}
for ($i = 0; $i < 60; $i++) {
    $svg .= sprintf('<circle cx="%d" cy="%d" r="1" fill="rgb(%d,%d,%d)"/>',
        rnd(0, $w), rnd(0, $h), rnd(140, 210), rnd(140, 210), rnd(140, 210));
}

// Each letter: its own colour, height and tilt
for ($i = 0; $i < strlen($code); $i++) {
    $x = 20 + $i * 27 + rnd(-3, 3);
    $y = 34 + rnd(-6, 6);
    $svg .= sprintf('<text x="%d" y="%d" font-family="Verdana, Arial, sans-serif" font-size="26" font-weight="bold" '
        . 'fill="rgb(%d,%d,%d)" transform="rotate(%d %d %d)">%s</text>',
        $x, $y, rnd(0, 90), rnd(0, 90), rnd(0, 90),
        rnd(-25, 25), $x, $y, $code[$i]);
}
$svg .= '</svg>';

// Throw away anything that was printed by accident, then send only the clean image.
ob_end_clean();

header("Content-Type: image/svg+xml; charset=UTF-8");
header("Cache-Control: no-store, no-cache, must-revalidate");
header("Pragma: no-cache");
echo $svg;
exit;
