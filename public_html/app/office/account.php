<?php
$ran = setting('cron_last'); $fresh = $ran && strtotime($ran) > time() - 1200;
$by = ['email' => 'Email', 'sms' => 'SMS', 'both' => 'Email and SMS'];
$cur = rows('SELECT * FROM {currencies} ORDER BY code');
$set = fn(string $v, string $none = 'Not set') => $v !== '' ? e($v) : '<span class="muted">' . $none . '</span>';
$box = function (string $s, string $icon, string $title, array $rows, string $extra = '') {
    $h = '<section class="card setbox" id="' . $s . '"><header><span class="tile">' . icon($icon) . '</span><h2>' . $title . '</h2><a class="btn" href="?p=account&amp;a=edit&amp;s=' . $s . '" aria-label="Edit ' . e($title) . '">' . icon('pencil') . 'Edit</a></header><dl>';
    foreach ($rows as $k => $v) $h .= "<div><dt>$k</dt><dd>$v</dd></div>";
    return "$h</dl>$extra</section>";
};
$rates = [];
foreach ($cur as $c) if ($c['code'] !== base_cur()) $rates['1 ' . e($c['code'])] = e(base_cur() . ' ' . (float) $c['rate']);
$auto = '<h3>Automatic sending</h3><p>' . ($fresh ? badge('On', 'good') . ' Last ran ' . d($ran, 'j M Y, H:i') . '.' : badge('Only while the office is open', 'warn') . ' To send reminders at any time, open <b>Cron Jobs</b> in cPanel, choose <b>Once per five minutes</b>, and paste this command:') . '</p>' . ($fresh ? '' : '<pre>php ' . e(str_replace('\\', '/', realpath(ROOT))) . '/cron.php</pre>');
?>
<div class="head"><?= head_tile() ?><div class="ht"><h1>Settings</h1></div></div>
<div class="cols">
<?= $box('prefs', 'bell', 'Reminders and letters', ['My email' => $set(setting('notify_email')), 'My phone' => $set(my_phone()), 'Time zone' => e(setting('timezone')), 'Morning summary' => notice_by('digest') !== 'none' ? 'At ' . (int) setting('digest_hour') . ':00 by ' . $by[notice_by('digest')] : 'Off', 'Notifications' => '<a href="?p=notices">Choose what is sent</a>', 'Signature' => setting('signature') ? 'Added' : '<span class="muted">Not added</span>'], $auto) ?>
<?= $box('sms', 'smartphone', 'Shanfix SMS', ['Status' => sms_ready() ? badge('Details saved', 'good') : badge('Not set up', 'warn'), 'Sender ID' => $set(setting('sms_sender'), 'Account default'), 'Balance' => sms_ready() ? '<b id="balance" data-load>–</b>' : '–']) ?>
<?= $box('email', 'mail', 'Email', ['Mail server' => $set(setting('smtp_host'), 'Basic server mail'), 'Mailbox' => $set(setting('smtp_user')), 'Send from' => $set(setting('mail_from'))]) ?>
<?= $box('mpesa', 'smartphone', 'M-Pesa', ['Status' => mpesa_ready() ? badge(setting('pay_env') === 'sandbox' ? 'Practice mode' : 'On', setting('pay_env') === 'sandbox' ? 'warn' : 'good') : badge('Not set up', 'warn'), 'Business number' => $set(setting('pay_short')), 'One soda' => 'KES ' . e(setting('soda_price', '100'))]) ?>
<?= $box('bank', 'landmark', 'Bank details', ['Bank' => $set(setting('bank_name')), 'Account' => $set(setting('bank_account'))]) ?>
<?php $bk = book_set() ?>
<?= $box('booking', 'calendar-clock', 'Call booking', ['Visitors can book' => $bk['on'] ? badge('On', 'good') . ' <a href="../' . page_link('book') . '" target="_blank">See the page</a>' : badge('Off', 'warn'), 'Days' => e(implode(', ', array_map(fn($x) => substr(BOOK_DAYS[$x], 0, 3), $bk['days']))), 'Hours' => e("{$bk['from']} to {$bk['to']}"), 'Each call' => $bk['len'] . ' minutes']) ?>
<?= $box('money', 'banknote', 'Currencies', ['Main currency' => e(base_cur())] + $rates) ?>
<?= $box('login', 'lock', 'Login', ['Username' => e($user['username']), 'Password' => '••••••••••', 'Other people' => '<a href="?p=staff">Give someone a login</a>']) ?>
<section class="card setbox" id="app"><header><span class="tile"><?= icon('download') ?></span><h2>Install as an app</h2><button type="button" class="btn primary" data-install hidden>Install</button></header>
<ul class="plain"><li><b>Android:</b> open this page in Chrome, tap the ⋮ menu, then <b>Install app</b> or <b>Add to Home screen</b>.</li><li><b>iPhone and iPad:</b> open this page in Safari, tap <b>Share</b>, then <b>Add to Home Screen</b>.</li><li><b>Computer:</b> open this page in Chrome or Edge and click the install icon in the address bar.</li></ul>
<?php if (!is_https() && !preg_match('/^(localhost|127\.0\.0\.1)(:|$)/', $_SERVER['HTTP_HOST'] ?? '')): ?><p class="flash bad"><?= icon('circle-alert') ?>Installing needs https. Turn on AutoSSL in cPanel, then open the https address.</p><?php endif ?></section>
</div>
