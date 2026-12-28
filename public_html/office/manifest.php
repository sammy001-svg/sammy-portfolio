<?php
// Lets the office be installed as an app. Holds no records, so it needs no sign-in.
chdir(__DIR__);
require __DIR__ . '/../app/bootstrap.php';
boot();
header('Content-Type: application/manifest+json');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-cache');
$i = fn(string $s, string $p = 'any') => ['src' => "../assets/icons/office-$s.png", 'sizes' => preg_replace('/\D/', '', $s) . 'x' . preg_replace('/\D/', '', $s), 'type' => 'image/png', 'purpose' => $p];
$go = fn(string $n, string $u) => ['name' => $n, 'url' => "./?p=$u", 'icons' => [$i('192')]];
echo json_encode(['name' => explode(' ', setting('name', 'My'))[0] . "'s Office", 'short_name' => 'My Office', 'description' => 'Schedule, money, letters and family.',
    'start_url' => './', 'scope' => './', 'display' => 'standalone', 'background_color' => '#11131c', 'theme_color' => '#11131c', 'lang' => 'en',
    'icons' => [$i('192'), $i('512'), $i('mask512', 'maskable')],
    'shortcuts' => [$go('Add spending', 'expenses&a=new'), $go('Add a reminder', 'reminders&a=new'), $go('Calendar', 'calendar'), $go('Send a message', 'outbox&a=new')]], JSON_UNESCAPED_SLASHES);
