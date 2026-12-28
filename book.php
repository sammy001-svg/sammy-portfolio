<?php
/** Book a call: choose a day and time, then see, save or cancel it. Works without JavaScript. */
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
boot();
header('Cache-Control: no-store');
$b = book_set(); $post = $_SERVER['REQUEST_METHOD'] === 'POST';
$f = fn(string $k, int $max) => is_string($_POST[$k] ?? null) ? mb_substr(trim(str_replace("\r\n", "\n", mb_scrub($_POST[$k]))), 0, $max) : '';
$key = is_string($_GET['k'] ?? null) ? $_GET['k'] : ''; $mine = preg_match('/^[a-f0-9]{20}$/', $key) ? row('SELECT * FROM {bookings} WHERE token=?', [$key]) : null;
$why = ''; $wrong = ''; $old = ['name' => '', 'phone' => '', 'email' => '', 'how' => $b['how'][0], 'topic' => ''];
$past = $mine && strtotime($mine['start_at']) < time();

if ($mine && isset($_GET['ics'])) { header('Content-Type: text/calendar; charset=utf-8'); header('Content-Disposition: attachment; filename="call.ics"'); exit(book_ics($mine)); }
if ($post && $mine && !$past && $f('do', 10) === 'cancel') {
    if (q("UPDATE {bookings} SET status='cancelled' WHERE id=? AND status='confirmed'", [$mine['id']])->rowCount()) { book_tell_me($mine, 'booking_gone', "bookgone:{$mine['id']}:" . date('YmdHis')); send_soon(); }
    header('Location: ' . page_link('book', $key), true, 303); exit;
}
$day = is_string($_GET['d'] ?? null) ? $_GET['d'] : ''; $time = is_string($_GET['t'] ?? null) ? $_GET['t'] : '';
if ($post) { $day = $f('d', 10); $time = $f('t', 5); }
$days = $mine || $key !== '' ? [] : book_days();
if ($day === '' || !isset($days[$day])) { if (!isset($days[$day])) $time = ''; $day = $day !== '' && book_free($day) ? $day : (string) array_key_first($days); }
$free = $day !== '' ? array_map(fn($t) => $t->format('H:i'), book_free($day)) : [];
if ($time !== '' && !in_array($time, $free, true)) { if ($post) $why = 'Someone just took that time. Please choose another.'; $time = ''; }

if ($post && !$mine && $key === '' && $why === '') {
    $old = ['name' => $f('name', 120), 'phone' => $f('phone', 40), 'email' => $f('email', 190), 'how' => in_array($f('how', 255), $b['how'], true) ? $f('how', 255) : $b['how'][0], 'topic' => $f('topic', 2000)];
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if ($f('website', 10) !== '') { header('Location: ./', true, 303); exit; } // hidden field: only bots fill it
    if (!$b['on'] || $time === '') $why = 'Choose a time first.';
    elseif ($old['name'] === '') [$why, $wrong] = ['Please add your name.', 'name'];
    elseif (!preg_match('/^\+?[\d ()-]{7,25}$/', $old['phone'])) [$why, $wrong] = ['Add a phone number I can call.', 'phone'];
    elseif ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) [$why, $wrong] = ['That email address does not look right.', 'email'];
    elseif (val('SELECT COUNT(*) FROM {bookings} WHERE ip=? AND created_at>?', [$ip, date('Y-m-d H:i:s', time() - 86400)]) >= 4) $why = 'You have booked several calls already. Please use WhatsApp instead.';
    else {
        $lock = 'book_' . config('db_name'); val('SELECT GET_LOCK(?,8)', [$lock]); // two people cannot take the same time
        $ok = in_array($time, array_map(fn($t) => $t->format('H:i'), book_free($day)), true);
        if ($ok) $id = insert('bookings', $old + ['start_at' => "$day $time:00", 'minutes' => $b['len'], 'status' => 'confirmed', 'notes' => '', 'token' => $tok = bin2hex(random_bytes(10)), 'ip' => $ip, 'created_at' => date('Y-m-d H:i:s')]);
        val('SELECT RELEASE_LOCK(?)', [$lock]);
        if ($ok) {
            $r = row('SELECT * FROM {bookings} WHERE id=?', [$id]);
            book_tell_me($r, 'booking_new', "bookings:$id"); book_tell($r, 'booking_ok', "auto:booking:$id", ['open' => 1]); count_win('booking'); send_soon();
            header('Location: ' . page_link('book', $tok), true, 303); exit;
        }
        $why = 'Someone just took that time. Please choose another.'; $time = ''; $free = array_map(fn($t) => $t->format('H:i'), book_free($day));
    }
}
if ($why !== '') http_response_code(422);
if ($key !== '' && !$mine) http_response_code(404);

require ROOT . '/app/site/common.php';
$private = $key !== '' || !$b['on'];
$countAs = 'book'; [$pageTitle, $pageDesc, $pagePath, $ogImage] = ["Book a call | $name", "Choose a day and time to talk with $name about your website, software or design project.", page_link('book', $key), ''];
require ROOT . '/app/site/head.php';
$go = fn(string $d, string $t = '') => page_link('book') . "?d=$d" . ($t !== '' ? "&t=$t" : '') . ($t !== '' ? '#details' : '#times');
$bad = fn(string $k) => $wrong === $k ? ' aria-invalid="true" aria-describedby="wrong"' : '';
?>
<body>
<a class="skip" href="#book">Skip to the times</a>
<?php require ROOT . '/app/site/banner.php' ?>
<div class="wrap">
<?php $noHub = true; require ROOT . '/app/site/idcard.php' ?>
<main id="book" tabindex="-1"><?php if ($mine): $v = book_vars($mine); $on = $mine['status'] === 'confirmed'; ?><section class="panels gate"><span class="ico"><?= icon($on ? 'calendar-clock' : 'x') ?></span><h2><?= $on ? ($past ? 'This call has passed' : 'Your call is booked') : ($mine['status'] === 'done' ? 'This call is done' : 'This call is cancelled') ?></h2>
<dl class="facts slip"><?php foreach (['When' => date('l j F Y', strtotime($mine['start_at'])), 'Time' => date('H:i', strtotime($mine['start_at'])) . ', ' . $v['zone'], 'How' => $mine['how'], 'Lasts' => (int) $mine['minutes'] . ' minutes'] as $k => $x): ?><div><dt><?= $k ?></dt><dd><?= e($x) ?></dd></div><?php endforeach ?></dl>
<?php if ($on && !$past): ?><p>I will call you on <?= e($mine['phone']) ?>. Keep this page to change your plans.</p><p><a class="btn fill" href="<?= e(page_link('book', $key) . (str_contains(page_link('book', $key), '?') ? '&' : '?')) ?>ics=1"><?= icon('calendar-days') ?>Add to my calendar</a></p><form method="post" action="<?= e(page_link('book', $key)) ?>" class="msg"><input type="hidden" name="do" value="cancel"><button class="btn wide"><?= icon('x') ?>Cancel this call</button></form>
<?php else: ?><p><a class="btn fill" href="<?= page_link('book') ?>"><?= icon('calendar-clock') ?>Book another call</a></p><?php endif ?></section>
<?php elseif ($key !== ''): ?><section class="panels gate"><span class="ico"><?= icon('link') ?></span><h2>This link is not working</h2><p>The address may be incomplete.</p><p><a class="btn fill" href="<?= page_link('book') ?>">Book a call</a></p></section>
<?php elseif (!$days): ?><section class="panels gate"><span class="ico"><?= icon('calendar-days') ?></span><h2>No times are open right now</h2><p>Send me a message and we will find a time that suits you.</p><p><?php if ($main): ?><a class="btn fill" href="<?= e($main) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?>Chat on WhatsApp</a><?php else: ?><a class="btn fill" href="./#contact">Send a message</a><?php endif ?></p></section>
<?php else: ?><section class="panels book"><header><h2>Book a call</h2><p class="lead"><?= e(setting('book_text', 'Choose a day and time that suits you. I will call you then.')) ?></p></header>
<h3 id="day-h"><b>1</b><span>Choose a day</span></h3><nav class="bdays" aria-labelledby="day-h"><?php foreach ($days as $d => $n): $ts = strtotime($d); ?><a href="<?= e($go($d)) ?>"<?= $d === $day ? ' aria-current="date"' : '' ?>><small><?= date('l', $ts) ?></small><strong><?= date('j', $ts) ?></strong><small><?= date('F', $ts) ?></small></a><?php endforeach ?></nav>
<h3 id="times"><b>2</b><span>Choose a time</span></h3><p class="lead"><?= $b['len'] ?> minutes, <?= e(book_zone()) ?></p><nav class="btimes" aria-labelledby="times"><?php foreach ($free as $t): ?><a href="<?= e($go($day, $t)) ?>"<?= $t === $time ? ' aria-current="time"' : '' ?>><?= $t ?></a><?php endforeach ?></nav>
<?php if ($why && $time === ''): ?><p class="note bad" role="alert"><?= e($why) ?></p><?php endif ?>
<?php if ($time !== ''): ?><h3 id="details"><b>3</b><span>Your details</span></h3><p class="lead"><?= e(date('l j F Y', strtotime($day))) ?>, <?= e($time) ?></p>
<form method="post" action="<?= page_link('book') ?>#details" class="msg" novalidate><input type="hidden" name="d" value="<?= e($day) ?>"><input type="hidden" name="t" value="<?= e($time) ?>">
<?php if ($why): ?><p class="note bad" id="wrong" role="alert"><?= e($why) ?></p><?php endif ?>
<label>Your name<input name="name" maxlength="120" autocomplete="name" required value="<?= e($old['name']) ?>"<?= $bad('name') ?>></label><label>Phone or WhatsApp<input type="tel" name="phone" maxlength="40" autocomplete="tel" required value="<?= e($old['phone']) ?>"<?= $bad('phone') ?>></label>
<label>Email<input type="email" name="email" maxlength="190" autocomplete="email" value="<?= e($old['email']) ?>"<?= $bad('email') ?>></label><label>How shall we talk?<select name="how"><?php foreach ($b['how'] as $h): ?><option value="<?= e($h) ?>"<?= $h === $old['how'] ? ' selected' : '' ?>><?= e($h) ?></option><?php endforeach ?></select></label>
<label class="wide">What is it about?<textarea name="topic" rows="4" maxlength="2000"><?= e($old['topic']) ?></textarea></label><label class="trap" aria-hidden="true">Leave this empty<input name="website" tabindex="-1" autocomplete="off"></label><button class="btn fill"><?= icon('check') ?>Book this call</button></form><?php endif ?></section><?php endif ?>
</main>
<?php require ROOT . '/app/site/foot.php' ?>
</div></body></html>
