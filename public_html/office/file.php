<?php
// Sends a private photo or document, only to the signed-in owner.
const OFFICE = true;
require __DIR__ . '/../app/bootstrap.php';
boot();
start_session();
$f = (string) ($_GET['f'] ?? '');
$u = isset($_SESSION['uid']) ? row('SELECT password_hash FROM {users} WHERE id=?', [$_SESSION['uid']]) : null;
$ok = $u && time() - ($_SESSION['seen'] ?? 0) <= 7200 && hash_equals($_SESSION['pw'] ?? '', hash('sha256', $u['password_hash']));
session_write_close();
$path = ROOT . '/storage/private/' . $f;
if (!$ok || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp|pdf)$/', $f, $x) || !is_file($path)) { http_response_code(404); exit('Not found.'); }
header('Content-Type: ' . ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf'][$x[1]]);
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex');
readfile($path);
