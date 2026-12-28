<?php
/** Shared documents: opened by a secret link, without signing in. */
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require ROOT . '/app/docs.php';
boot();
$GLOBALS['no_lang'] = true; $noCount = true; // private: shown as it was written, and not counted
require ROOT . '/app/site/common.php';
header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex, nofollow, noarchive');
$token = is_string($_GET['d'] ?? null) ? $_GET['d'] : '';
try { $doc = preg_match('/^[a-f0-9]{28}$/', $token) ? row('SELECT * FROM {docs} WHERE token=?', [$token]) : null; } catch (PDOException) { $doc = null; }
$open = $doc && doc_open($doc);
$self = page_link('share', $doc ? $token : 'x');
$to = fn(string $x) => $self . (str_contains($self, '?') ? '&' : '?') . $x;

// ---- Password: remembered on this device for 12 hours, until it is changed ----
$locked = $open && $doc['password'] !== '';
$wrong = '';
if ($locked) {
    $pw = unseal($doc['password']);
    $jar = 'share_' . substr(hash('sha256', $token), 0, 12);
    $sign = fn(int $till) => $till . '-' . hash_hmac('sha256', "$token|$pw|$till", 'share' . config('cron_key'));
    $c = is_string($_COOKIE[$jar] ?? null) ? $_COOKIE[$jar] : '';
    if ($pw !== '' && (int) $c > time() && hash_equals($sign((int) $c), $c)) $locked = false;
    elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $ip = 's:' . ($_SERVER['REMOTE_ADDR'] ?? '');
        q('DELETE FROM {login_attempts} WHERE at < ?', [date('Y-m-d H:i:s', time() - 900)]);
        $typed = is_string($_POST['password'] ?? null) ? trim($_POST['password']) : '';
        if (val('SELECT COUNT(*) FROM {login_attempts} WHERE ip=?', [$ip]) >= 8) { http_response_code(429); $wrong = 'Too many attempts. Wait 15 minutes and try again.'; }
        elseif ($pw !== '' && hash_equals($pw, $typed)) {
            q('DELETE FROM {login_attempts} WHERE ip=?', [$ip]);
            setcookie($jar, $sign(time() + 43200), ['expires' => time() + 43200, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https()]);
            header("Location: $self", true, 303); exit;
        } else { insert('login_attempts', ['ip' => $ip, 'at' => date('Y-m-d H:i:s')]); $wrong = 'That password is not right. Check it and try again.'; }
    }
}

$owner = false;
if ($open && isset($_COOKIE['sid_pf'])) { start_session(); $owner = isset($_SESSION['uid']); session_write_close(); } // my own visits are not counted
$robot = (bool) preg_match('/bot|crawl|spider|preview|whatsapp|facebook|telegram|slack|curl|wget|^$/i', $_SERVER['HTTP_USER_AGENT'] ?? '');
$files = $open && !$locked ? doc_files((int) $doc['id']) : [];
$total = array_sum(array_column($files, 'size'));

// ---- One file, or all of them ----
$want = $_GET['f'] ?? null;
if ($want !== null) {
    $gone = function (): never { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); exit('This file is not available.'); };
    if ($locked) { header("Location: $self"); exit; }
    if (!$open || !is_string($want)) $gone();
    $dl = isset($_GET['dl']);
    if ($dl && !$doc['download']) $gone();
    $count = !$owner && $_SERVER['REQUEST_METHOD'] === 'GET' && preg_match('/^(bytes=0-.*)?$/', $_SERVER['HTTP_RANGE'] ?? '');
    if ($want === 'all') {
        if (!$dl || !$files) $gone();
        if ($count) q('UPDATE {doc_files} SET downloads=downloads+1 WHERE doc_id=?', [$doc['id']]);
        send_zip($files, $doc['title']);
    }
    foreach ($files as $f) if ((string) $f['id'] === $want) {
        if (isset($_GET['page'])) { if (!in_array($f['kind'], ['text', 'table'], true)) $gone(); header('Content-Type: text/html; charset=utf-8'); exit(preview_html($f)); }
        if (!$dl && $f['kind'] === '') $gone();
        if ($dl && $count) q('UPDATE {doc_files} SET downloads=downloads+1 WHERE id=?', [$f['id']]);
        send_file($f, $dl);
    }
    $gone();
}
if ($open && !$locked && !$owner && !$robot && !isset($_COOKIE["seen_{$doc['id']}"])) {
    q('UPDATE {docs} SET views=views+1, opened_at=? WHERE id=?', [date('Y-m-d H:i:s'), $doc['id']]);
    if (!(int) $doc['views']) { notice('doc_open', ['title' => $doc['title']], "doc:{$doc['id']}:" . substr($doc['token'], 0, 8), null, ['rows' => ['When' => date('j M Y, H:i')], 'button' => ['See the share', office_link("?p=docs&a=view&id={$doc['id']}")]]); send_soon(); }
    setcookie("seen_{$doc['id']}", '1', ['expires' => time() + 1800, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https()]);
}
if (!$doc) http_response_code(404); elseif (!$open) http_response_code(410);

$private = true;
$shown = $open && !$locked;
[$pageTitle, $pageDesc, $pagePath, $ogImage] = [($shown ? $doc['title'] : 'Shared documents') . " | $name", "Shared with you by $name.", '', ''];
require ROOT . '/app/site/head.php';
$chat = $phones ? wa(reset($phones)[0], $open ? "Hello $name, I am writing about the documents you shared with me." : "Hello $name, the link to your documents no longer opens for me. Could you send it again?") : '';
?>
<body>
<a class="skip" href="#list">Skip to the documents</a>
<?php require ROOT . '/app/site/banner.php' ?>
<div class="wrap">
<?php $main = $chat; $noHub = true; require ROOT . '/app/site/idcard.php'; $many = count($files) ?>
<main id="list" tabindex="-1">
<?php if (!$open): ?>
<section class="panels gate"><span class="ico"><?= icon('link') ?></span><h2>This link is not working</h2><p><?= $doc && $doc['live'] ? 'It ended on ' . d($doc['expires_on'], 'j F Y') . '.' : 'It may have been closed, or the address may be incomplete.' ?> Please ask <?= e($name) ?> for a new one.</p></section>
<?php elseif ($locked): ?>
<section class="panels gate"><span class="ico"><?= icon('lock') ?></span><h2>Enter the password</h2><p><?= e($name) ?> shared these documents with a password.</p>
<form method="post" action="<?= e($self) ?>" class="msg"><label class="wide">Password<input type="password" name="password" required autofocus autocomplete="off" autocapitalize="none"<?= $wrong ? ' aria-invalid="true" aria-describedby="wrong"' : '' ?>></label><?php if ($wrong): ?><p class="note" id="wrong" role="alert"><?= e($wrong) ?></p><?php endif ?><button class="btn fill wide"><?= icon('folder-open') ?>Open documents</button></form></section>
<?php else: ?>
<section class="panels docs">
<header class="doc-h"><div><p class="kicker"><?= $doc['recipient'] !== '' ? 'Prepared for ' . e($doc['recipient']) : 'Shared with you' ?></p><h2><?= e($doc['title']) ?></h2>
<p class="doc-meta"><?php if ($many): ?><span><?= icon('folder-open') . $many . ($many === 1 ? ' file, ' : ' files, ') . file_size_text($total) ?></span><?php endif ?><span><?= icon('calendar-days') . 'Shared ' . d($doc['created_at'], 'j F Y') ?></span><?php if ($doc['expires_on']): ?><span><?= icon('clock') . 'Open until ' . d($doc['expires_on'], 'j F Y') ?></span><?php endif ?></p></div>
<?php if ($doc['download'] && $many > 1 && $total < 3.9e9): ?><a class="btn fill" href="<?= e($to('f=all&dl=1')) ?>"><?= icon('download') ?>Download all</a><?php endif ?></header>
<div class="doc-b<?= $many && $doc['message'] !== '' ? ' both' : '' ?>">
<?php if ($doc['message'] !== ''): ?><div class="prose"><?= rich($doc['message']) ?></div><?php endif ?>
<?php if ($many): ?><ul class="files"><?php foreach ($files as $f): [$look, $ic, $label] = file_look($f['name']); $view = $to("f={$f['id']}"); $x = file_ext($f['name']); ?>
<li><span class="ft <?= $look ?>"><?= $f['kind'] === 'image' && $f['size'] < 2500000 ? '<img src="' . e($view) . '" alt="" loading="lazy">' : icon($ic) ?></span>
<span class="fn"><b><?= e($f['name']) ?></b><small><?= e($label . ', ' . file_size_text((float) $f['size'])) ?><?= !$doc['download'] && $f['kind'] === '' ? '. Cannot be opened here, ask for a copy' : '' ?></small></span>
<span class="fb"><?php if ($f['kind'] !== ''): ?><a class="btn" href="<?= e($view) ?>" target="_blank" rel="noopener" data-view="<?= $f['kind'] ?>" data-name="<?= e($f['name']) ?>" aria-label="View <?= e($f['name']) ?>"><?= icon('eye') ?>View</a><?php endif ?>
<?php if ($doc['download']): ?><a class="btn<?= $many === 1 ? ' fill' : '' ?>" href="<?= e("$view&dl=1") ?>" data-dl-of="<?= e($view) ?>" aria-label="Download <?= e($f['name']) ?>"><?= icon('download') ?>Download</a><?php endif ?></span></li>
<?php endforeach ?></ul><?php endif ?>
</div></section>
<dialog id="viewer" class="viewer" aria-labelledby="vw-t"><header><button class="key" data-go="-1" aria-label="Previous file"><?= icon('chevron-left') ?></button><button class="key" data-go="1" aria-label="Next file"><?= icon('chevron-right') ?></button><h2 id="vw-t"></h2><a class="btn fill" hidden><?= icon('download') ?><span>Download</span></a><button class="key" data-shut aria-label="Close"><?= icon('x') ?></button></header><div class="vw"></div></dialog>
<?php endif ?>
</main>
<footer class="foot"><?= $mark ?><strong><?= e($name) ?></strong><p><?= e(setting('footer')) ?></p><p><a class="btn" href="./"><?= icon('globe') ?>Visit my website</a></p></footer>
</div>
<?php if ($shown): ?><script src="<?= $v('assets/js/share.js') ?>" defer></script><?php endif ?>
</body></html>
