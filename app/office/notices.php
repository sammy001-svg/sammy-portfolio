<?php
$fresh = strtotime(setting('cron_last') ?: '2000-01-01') > time() - 1200;
$last = array_column(rows("SELECT SUBSTRING_INDEX(origin,':',1) o, MAX(created_at) t FROM {outbox} WHERE origin IS NOT NULL GROUP BY o"), 't', 'o');
$parts = ['me' => ['For me', 'What your office tells you.'], 'them' => ['For other people', 'What visitors, clients and friends receive from you.']];
$own = ['reminder' => ['reminders', 'Chosen on each reminder'], 'event' => ['events', 'Chosen on each entry'], 'debt_due' => ['debts_owed', 'Chosen for each person'], 'debt_paid' => ['debts_owed', 'Chosen when you record it'], 'reminder_other' => ['reminders', 'Chosen on each reminder'], 'news_confirm' => ['subscribers', 'Always on']];
?>
<div class="head"><?= head_tile() ?><div class="ht"><h1>Notifications</h1><p class="muted">Every message your office and website send, by email and SMS.</p></div><div class="actions"><a class="btn" href="?p=outbox"><?= icon('send') ?>See what was sent</a><a class="btn primary" href="?p=news&amp;a=new"><?= icon('megaphone') ?>New announcement</a></div></div>
<section class="figures ready">
<div><span>My email</span><b><?= e(setting('notify_email') ?: 'Not set') ?></b><?= setting('notify_email') ? '' : '<a href="?p=account&amp;a=edit&amp;s=prefs">Add it</a>' ?></div>
<div><span>My phone</span><b><?= e(my_phone() ?: 'Not set') ?></b><a href="?p=account&amp;a=edit&amp;s=prefs">Change</a></div>
<div><span>Shanfix SMS</span><b><?= sms_ready() ? 'Ready' : 'Not set up' ?></b><?= sms_ready() ? '' : '<a href="?p=account&amp;a=edit&amp;s=sms">Set it up</a>' ?></div>
<div><span>Automatic sending</span><b><?= $fresh ? 'On' : 'Only while the office is open' ?></b><?= $fresh ? '' : '<a href="?p=account#prefs">Turn it on</a>' ?></div></section>
<nav class="chips" aria-label="Jump to"><?php foreach ($parts as $f => [$t]): ?><a href="#for-<?= $f ?>"><?= $t ?></a><?php endforeach ?></nav>
<?php foreach ($parts as $for => [$title, $sub]): $groups = []; foreach (notices() as $k => $d) if ($d['for'] === $for) $groups[$d['group']][$k] = $d; ?>
<section class="for" id="for-<?= $for ?>"><h2><?= $title ?></h2><p class="muted"><?= $sub ?></p><div class="cols">
<?php foreach ($groups as $g => $list): ?><section class="card tell"><header><h3><?= e($g) ?></h3></header><ul><?php foreach ($list as $k => $d): $by = notice_by($k); ?>
<li id="<?= $k ?>" class="<?= $by === 'none' ? 'off' : '' ?>" style="--n1:<?= $d['c'][0] ?>;--n2:<?= $d['c'][1] ?>"><span class="nt-i"><?= icon($d['icon']) ?></span><div class="nt"><a href="?p=notices&amp;a=see&amp;k=<?= $k ?>"><?= e($d['title']) ?></a><small><?= e($d['when']) ?></small></div>
<?php if (isset($own[$k])): ?><a class="nt-own" href="?p=<?= $own[$k][0] ?>"><?= $own[$k][1] ?></a><?php else: ?><form method="post" action="?p=notices&amp;a=by&amp;k=<?= $k ?>" data-auto><?= csrf_field() ?><select name="by" aria-label="Send “<?= e($d['title']) ?>” by"><?php foreach ($for === 'me' ? WAYS : WAYS_THEM as $w => $l): ?><option value="<?= $w ?>"<?= $w === $by ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?></select><noscript><button class="btn">Save</button></noscript></form><?php endif ?></li><?php endforeach ?></ul></section><?php endforeach ?>
</div></section><?php endforeach ?>
