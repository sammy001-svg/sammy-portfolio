<?php
/** One notification: how it looks, and a way to try it. */
[$s, , $t] = notice_sample($key); $by = notice_by($key);
?>
<div class="head"><span class="tile big nt-big" style="--n1:<?= $d['c'][0] ?>;--n2:<?= $d['c'][1] ?>"><?= icon($d['icon']) ?></span><div class="ht"><p class="crumb"><a href="?p=notices#<?= $key ?>"><?= icon('chevron-left') ?>Notifications</a></p><h1><?= e($d['title']) ?></h1><p class="muted"><?= e($d['when']) ?><?= $d['by'] === 'own' ? '' : '. ' . badge($by === 'none' ? 'Off' : (WAYS_THEM[$by] ?? ''), $by === 'none' ? 'warn' : 'good') ?></p></div>
<div class="actions"><?= setting('notify_email') !== '' ? post_button("?p=notices&a=test&k=$key", 'Email me a test', 'mail', 'btn', '', ['by' => 'email']) : '' ?><?= sms_ready() ? post_button("?p=notices&a=test&k=$key", 'SMS me a test', 'smartphone', 'btn', 'This uses your SMS units. Send it to ' . my_phone() . '?', ['by' => 'sms']) : '' ?><a class="btn primary" href="?p=notices&amp;a=edit&amp;k=<?= $key ?>"><?= icon('pencil') ?>Edit</a></div></div>
<p class="muted">The names and amounts below are examples.</p>
<?= preview_pair("?p=notices&a=mail&k=$key", $s, $t) ?>
