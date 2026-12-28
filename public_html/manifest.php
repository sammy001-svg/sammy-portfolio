<?php
// Lets visitors install the website as an app.
require __DIR__ . '/app/bootstrap.php';
boot();
header('Content-Type: application/manifest+json');
header('Cache-Control: no-cache');
$i = fn(string $s, string $p = 'any') => ['src' => "assets/icons/site-$s.png", 'sizes' => preg_replace('/\D/', '', $s) . 'x' . preg_replace('/\D/', '', $s), 'type' => 'image/png', 'purpose' => $p];
$w = preg_split('/\s+/', trim(setting('name', 'Portfolio')));
echo json_encode(['name' => setting('name', 'Portfolio'), 'short_name' => $w[0] . (count($w) > 1 ? ' ' . end($w) : ''), 'description' => setting('seo_desc'),
    'start_url' => './', 'scope' => './', 'display' => 'standalone', 'background_color' => '#1b1d21', 'theme_color' => '#1b1d21', 'lang' => 'en',
    'icons' => [$i('192'), $i('512'), $i('mask512', 'maskable')]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
