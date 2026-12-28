<?php
/** Sign up for my updates, confirm it, and stop it again. Nothing changes until a button is pressed, because mail scanners open links by themselves. */
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require ROOT . '/app/modules.php';
boot();
header('Referrer-Policy: no-referrer');
$f = fn(string $k, int $max) => is_string($_POST[$k] ?? null) ? mb_substr(trim(mb_scrub($_POST[$k])), 0, $max) : '';
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$key = is_string($_GET['k'] ?? null) ? $_GET['k'] : ''; $sub = $key !== '' ? find_subscriber($key) : null;
$old = ['name' => '', 'email' => '', 'phone' => '']; $why = ''; $done = ''; $wrong = '';

if ($post && $sub) {
    $col = $sub['ch'] === 'e' ? 'email_on' : 'sms_on';
    if ($f('do', 5) === 'yes') { if (!$sub['on'] && !$sub['email_on'] && !$sub['sms_on']) count_win('signup'); update('subscribers', (int) $sub['id'], [$col => 1]); $done = 'on'; }
    else { // the same address may be on the list twice
        foreach (rows("SELECT id, email, phone FROM {subscribers} WHERE $col=1") as $r) if ($sub['ch'] === 'e' ? strcasecmp($r['email'], $sub['email']) === 0 : msisdn($r['phone']) === msisdn($sub['phone'])) update('subscribers', (int) $r['id'], [$col => 0]);
        update('subscribers', (int) $sub['id'], [$col => 0]);
        q("DELETE FROM {outbox} WHERE status='queued' AND origin LIKE 'news:%' AND channel=? AND to_addr=?", [$sub['ch'] === 'e' ? 'email' : 'sms', $sub['ch'] === 'e' ? $sub['email'] : msisdn($sub['phone'])]);
        $done = 'off';
    }
} elseif ($post && $key === '') {
    $old = ['name' => $f('name', 120), 'email' => $f('email', 190), 'phone' => sms_ready() ? $f('phone', 40) : '']; $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $num = $old['phone'] !== '' ? msisdn($old['phone']) : null;
    if ($f('website', 10) !== '') $done = 'sent'; // hidden field: only bots fill it
    elseif ($old['email'] === '' && $old['phone'] === '') [$why, $wrong] = [sms_ready() ? 'Add your email or your phone number.' : 'Add your email.', 'email'];
    elseif ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) [$why, $wrong] = ['That email address does not look right.', 'email'];
    elseif ($old['phone'] !== '' && !$num) [$why, $wrong] = ['Enter a Kenyan mobile number, such as 0712 345 678.', 'phone'];
    elseif (val('SELECT COUNT(*) FROM {subscribers} WHERE ip=? AND created_at>?', [$ip, date('Y-m-d H:i:s', time() - 3600)]) >= 5) $why = 'You have signed up several times already. Please try again later.';
    else {
        // An address someone else already uses keeps its own row, and the answer is the same either way.
        $byMail = $old['email'] !== '' ? row("SELECT * FROM {subscribers} WHERE email=? ORDER BY email_on DESC, id LIMIT 1", [$old['email']]) : null; $byTel = null;
        if ($num) foreach (rows("SELECT * FROM {subscribers} WHERE phone<>'' ORDER BY sms_on DESC, id") as $r) if (msisdn($r['phone']) === $num) { $byTel = $r; break; }
        $new = ['name' => $old['name'], 'notes' => 'Signed up on the website', 'email_on' => 0, 'sms_on' => 0, 'ip' => $ip];
        $add = ['email' => !$byMail ? $old['email'] : '', 'phone' => $num && !$byTel ? "+$num" : ''];
        if ($add['email'] . $add['phone'] !== '') { $r = row('SELECT * FROM {subscribers} WHERE id=?', [insert('subscribers', $new + $add)]); if ($add['email'] !== '') $byMail = $r; if ($add['phone'] !== '') $byTel = $r; }
        foreach (['e' => $byMail, 's' => $byTel] as $ch => $r) {
            if (!$r || $r[$ch === 'e' ? 'email_on' : 'sms_on']) continue;
            $link = news_link($r, $ch);
            notice('news_confirm', ['link' => $link, 'name' => first_name($old['name'])], "auto:join:{$r['id']}$ch:" . date('YmdHi'), $r, ['open' => 1, 'button' => ['Yes, send me updates', $link]], $ch === 'e' ? 'email' : 'sms');
        }
        send_soon();
        $done = 'sent';
    }
    if ($why) http_response_code(422);
}
if ($key !== '' && !$sub) http_response_code(404);

require ROOT . '/app/site/common.php';
$private = true;
[$pageTitle, $pageDesc, $pagePath, $ogImage] = ["Get my updates | $name", "News and offers from $name, by email or SMS.", page_link('updates'), ''];
require ROOT . '/app/site/head.php';
$ch = ($sub['ch'] ?? 'e') === 'e' ? 'emails' : 'SMS messages'; $self = $key !== '' ? page_link('updates', $key) : page_link('updates');
$btn = fn(string $do, string $label, string $ic) => '<form method="post" action="' . e($self) . '" class="msg"><input type="hidden" name="do" value="' . $do . '"><button class="btn fill wide">' . icon($ic) . $label . '</button></form>';
?>
<body>
<a class="skip" href="#updates">Skip to the form</a>
<?php require ROOT . '/app/site/banner.php' ?>
<div class="wrap">
<?php $noHub = true; require ROOT . '/app/site/idcard.php' ?>
<main id="updates" tabindex="-1"><section class="panels gate">
<?php if ($done === 'sent'): ?><span class="ico"><?= icon('circle-check') ?></span><h2>One more step</h2><p>I sent you a message. Open it and confirm, and you are on the list.</p>
<?php elseif ($done === 'on'): ?><span class="ico"><?= icon('circle-check') ?></span><h2>You are on the list</h2><p>You will get my updates. Every one has a link to stop them.</p>
<?php elseif ($done === 'off'): ?><span class="ico"><?= icon('circle-check') ?></span><h2>You are off the list</h2><p>You will not get any more <?= $ch ?> with my updates.</p><?= $btn('yes', 'That was a mistake, keep sending', 'megaphone') ?>
<?php elseif ($key !== '' && !$sub): ?><span class="ico"><?= icon('link') ?></span><h2>This link is not working</h2><p>The address may be incomplete, or it is too old. You can sign up again below.</p><p><a class="btn fill" href="<?= page_link('updates') ?>">Get my updates</a></p>
<?php elseif ($sub && !$sub['on']): ?><span class="ico"><?= icon('megaphone') ?></span><h2>Get my updates?</h2><p>Press the button to receive <?= $ch ?> with news and offers from <?= e($name) ?>.</p><?= $btn('yes', 'Yes, send me updates', 'check') ?>
<?php elseif ($sub): ?><span class="ico"><?= icon('megaphone') ?></span><h2>Stop my updates?</h2><p>You get <?= $ch ?> with news and offers from <?= e($name) ?>.</p><?= $btn('stop', "Stop these $ch", 'x') ?>
<?php else: ?><span class="ico"><?= icon('megaphone') ?></span><h2>Get my updates</h2><p>News, offers and new work<?= sms_ready() ? ', by email or SMS' : ' by email' ?>. Stop whenever you like.</p>
<form method="post" action="<?= e($self) ?>" class="msg" novalidate><label class="wide">Your name<input name="name" maxlength="120" autocomplete="name" value="<?= e($old['name']) ?>"></label>
<label class="wide">Email<input type="email" name="email" maxlength="190" autocomplete="email" value="<?= e($old['email']) ?>"<?= $wrong === 'email' ? ' aria-invalid="true" aria-describedby="wrong"' : '' ?>></label>
<?php if (sms_ready()): ?><label class="wide">Phone, for SMS<input type="tel" name="phone" maxlength="40" autocomplete="tel" placeholder="0712 345 678" value="<?= e($old['phone']) ?>"<?= $wrong === 'phone' ? ' aria-invalid="true" aria-describedby="wrong"' : '' ?>></label><?php endif ?>
<label class="trap" aria-hidden="true">Leave this empty<input name="website" tabindex="-1" autocomplete="off"></label><?php if ($why): ?><p class="note" id="wrong" role="alert"><?= e($why) ?></p><?php endif ?><button class="btn fill wide"><?= icon('megaphone') ?>Sign me up</button></form><?php endif ?>
</section></main>
<footer class="foot"><?= $mark ?><strong><?= e($name) ?></strong><p><?= e(setting('footer')) ?></p><p><a class="btn" href="./"><?= icon('globe') ?>Visit my website</a></p></footer>
</div></body></html>
