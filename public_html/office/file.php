<?php
// Sends a private photo or document, only to someone signed in who may see the record it belongs to.
const OFFICE = true;
require __DIR__ . '/../app/bootstrap.php';
boot();
start_session();
$f = (string) ($_GET['f'] ?? '');
$u = isset($_SESSION['uid']) ? row('SELECT * FROM {users} WHERE id=? AND active=1', [$_SESSION['uid']]) : null;
$ok = $u && time() - ($_SESSION['seen'] ?? 0) <= 7200 && hash_equals($_SESSION['pw'] ?? '', hash('sha256', $u['password_hash']));
session_write_close();
if ($ok && !$u['owner']) {
    require ROOT . '/app/modules.php'; require ROOT . '/app/data.php';
    $GLOBALS['me'] = $u; $ok = $f !== '' && $f === setting('signature') && sees('plan'); // for printed letters
    foreach (modules() as $k => $m) if (!$ok && sees(area($k))) foreach ($m['fields'] as $c => $def) if (!empty($def[2]['private']) && val("SELECT id FROM {{$k}} WHERE `$c`=?", [$f])) $ok = true;
}
$path = ROOT . '/storage/private/' . $f;
if (!$ok || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp|pdf)$/', $f, $x) || !is_file($path)) { http_response_code(404); exit('Not found.'); }
header('Content-Type: ' . ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf'][$x[1]]);
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex');
readfile($path);
