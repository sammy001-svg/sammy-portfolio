<?php
/** Draws the 1200 x 630 picture that WhatsApp, Facebook, LinkedIn and X show beside a link. Each one is drawn once and kept. */
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
boot();
$k = is_string($_GET['k'] ?? null) && preg_match('/^(home|links|cards|services|products|service|product|project|post)(?:-([a-z0-9-]{1,90}))?$/', $_GET['k'], $x) ? $x : null;
[$kind, $slug] = $k ? [$k[1], $k[2] ?? ''] : ['', ''];
$text = $k ? picture_text($kind, $slug) : null;
if (!$text) { http_response_code(404); exit('Not found.'); }
$plain = function (): never { header('Content-Type: image/jpeg'); readfile(ROOT . '/assets/img/skyline.jpg'); exit; };
if (!function_exists('imagettftext')) $plain();
$dir = ROOT . '/storage/og/'; $file = $dir . $kind . ($slug !== '' ? "-$slug" : '') . '-' . picture_mark($kind, $slug) . '.jpg';
if (!is_file($file)) {
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    foreach (glob($dir . $kind . ($slug !== '' ? "-$slug" : '') . '-??????????.jpg') ?: [] as $old) @unlink($old);
    $bold = ROOT . '/assets/fonts/ttf/Montserrat-Bold.ttf'; $med = ROOT . '/assets/fonts/ttf/Poppins-Medium.ttf';
    $im = imagecreatetruecolor(1200, 630);
    $sky = imagecreatefromjpeg(ROOT . '/assets/img/skyline.jpg');
    imagecopyresampled($im, $sky, 0, 0, 260, 0, 1200, 630, (int) round(imagesy($sky) * 1200 / 630), imagesy($sky));
    for ($i = 0; $i < 1200; $i++) imageline($im, $i, 0, $i, 630, imagecolorallocatealpha($im, 18, 19, 26, (int) round(14 + 106 * max(0, $i - 260) / 940))); // dark on the left, where the words are
    for ($i = 0; $i < 230; $i++) imageline($im, 0, 400 + $i, 1200, 400 + $i, imagecolorallocatealpha($im, 18, 19, 26, (int) round(127 - 70 * $i / 230)));
    [$r, $g, $b] = sscanf(preg_match('/^#[0-9a-f]{6}$/i', setting('accent')) ? setting('accent') : '#ff014f', '#%02x%02x%02x');
    $accent = imagecolorallocate($im, $r, $g, $b); $white = imagecolorallocate($im, 255, 255, 255); $soft = imagecolorallocate($im, 214, 218, 228);
    imagefilledrectangle($im, 0, 0, 14, 630, $accent);
    $wide = function (string $t, float $s, string $f): int { $q = imagettfbbox($s, 0, $f, $t); return $q[2] - $q[0]; };
    $write = fn(string $t, float $s, int $x, int $y, int $c, string $f) => imagettftext($im, $s, 0, $x, $y, $c, $f, $t);
    // My photo, or the logo, in a frame like the one on the website
    $pic = setting('photo') ? @imagecreatefromstring((string) @file_get_contents(ROOT . '/uploads/' . basename(setting('photo')))) : null;
    $pic = $pic ?: imagecreatefrompng(ROOT . '/assets/icons/site-512.png');
    $side = min(imagesx($pic), imagesy($pic)); $w = 300;
    if (setting('photo')) imagefilledrectangle($im, 1200 - 80 - $w - 8, 82, 1200 - 80 + 7, 82 + $w + 15, imagecolorallocate($im, 27, 29, 33));
    imagecopyresampled($im, $pic, 1200 - 80 - $w, 90, intdiv(imagesx($pic) - $side, 2), intdiv(imagesy($pic) - $side, 4), $w, $w, $side, $side);
    // The title, as large as fits in three lines
    [$title, $label] = $text; $room = 660;
    for ($size = 58; $size >= 26; $size -= 2) {
        $rows = ['']; foreach (preg_split('/\s+/', $title) as $word) { $n = count($rows) - 1; $try = trim("{$rows[$n]} $word"); if ($rows[$n] === '' || $wide($try, $size, $bold) <= $room) $rows[$n] = $try; else $rows[] = $word; }
        $end = 130 + ($label !== '' ? 26 : 0) + count($rows) * (int) round($size * 1.42) + 92 + ($title !== setting('name') ? 44 : 0); // the last line stays clear of the phone numbers
        if ($end <= 515 && count($rows) <= 3 && max(array_map(fn($l) => $wide($l, $size, $bold), $rows)) <= $room) break;
    }
    $rows = array_slice($rows, 0, 3); $line = (int) round($size * 1.42);
    $y = 130;
    if ($label !== '') { $write($label, 24, 80, $y, $accent, $med); $y += 26; }
    foreach ($rows as $l) { $y += $line; $write($l, $size, 80, $y, $white, $bold); }
    imagefilledrectangle($im, 80, $y + 34, 170, $y + 40, $accent);
    $jobs = implode(', ', array_slice(array_filter(lines(setting('roles')), fn($j) => !str_contains($j, ',')), 0, 2));
    $y += 92;
    if ($title !== setting('name')) { $write(setting('name'), 27, 80, $y, $white, $med); $y += 44; }
    if ($wide($jobs, 24, $med) <= $room) $write($jobs, 24, 80, $y, $soft, $med);
    $write(implode('     ', array_filter([setting('phone1'), setting('phone2')])), 24, 80, 572, $white, $med);
    if (!@imagejpeg($im, $file, 88)) { header('Content-Type: image/jpeg'); imagejpeg($im, null, 88); exit; }
}
header('Content-Type: image/jpeg'); header('Content-Length: ' . filesize($file)); header('Cache-Control: public, max-age=604800');
readfile($file);
