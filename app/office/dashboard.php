<?php
$now = new DateTimeImmutable();
$day0 = new DateTimeImmutable('today');
$today = $day0->format('Y-m-d');
$own = $GLOBALS['me']['owner']; $money = sees('money'); $plan = sees('plan');
$all = my_agenda($day0, $day0->modify('+1 day'));
$items = array_filter($all, fn($x) => $x['kind'] !== 'task');
$soon = array_slice(array_filter(my_agenda($day0->modify('+1 day'), $day0->modify('+8 day')), fn($x) => $x['kind'] !== 'task'), 0, 6);
$late = !$plan ? [] : rows("SELECT * FROM {reminders} WHERE done=0 AND audience='me' AND due_at<? ORDER BY due_at LIMIT 6", [$now->format('Y-m-d H:i:s')]);
$items = array_filter($items, fn($x) => !($x['kind'] === 'reminder' && $x['at'] < $now));
$tasks = !$plan ? [] : rows("SELECT * FROM {tasks} WHERE (done=0 AND (task_date<=? OR task_date IS NULL)) OR (done=1 AND DATE(done_at)=?) ORDER BY done, FIELD(priority,'high','normal','low'), task_date", [$today, $today]);
$done = count(array_filter($tasks, fn($t) => $t['done']));
$open = count($tasks) - $done;
$h = (int) $now->format('G');
$bits = [];
if ($open) $bits[] = $open === 1 ? '1 task' : "$open tasks";
if ($n = count(array_filter($items, fn($x) => $x['kind'] === 'event'))) $bits[] = $n === 1 ? '1 appointment' : "$n appointments";
if ($n = count($late)) $bits[] = $n === 1 ? '1 reminder waiting' : "$n reminders waiting";
if ($n = count(array_filter($items, fn($x) => $x['kind'] === 'money'))) $bits[] = $n === 1 ? '1 payment due' : "$n payments due";
$say = $bits ? 'Today you have ' . (count($bits) > 1 ? implode(', ', array_slice($bits, 0, -1)) . ' and ' . end($bits) : $bits[0]) . '.' : 'Nothing is waiting for you today.';

echo welcome(($h < 12 ? 'Good morning' : ($h < 17 ? 'Good afternoon' : 'Good evening')) . ', ' . explode(' ', my_name($GLOBALS['me']))[0], $now->format('l, j F Y') . '. ' . $say,
    ($money ? act('?p=expenses&a=new', 'wallet', 'Add spending', 'money') . act('?p=incomes&a=new', 'trending-up', 'Add income', 'money') : '') . ($plan ? act('?p=events&a=new', 'calendar-clock', 'Add to schedule', 'plan') . act('?p=letters', 'file-text', 'Write a letter', 'life') : '')
    . (!$money && sees('shop') ? act('?p=quotes', 'receipt', 'Quote requests', 'money') . act('?p=proposals', 'handshake', 'Proposals', 'plan') : '') . (!$money && sees('site') ? act('?p=messages', 'inbox', 'Messages', 'life') : ''));
if ($money) echo money_tiles();

ob_start(); ?>
<form method="post" action="?p=tasks&amp;a=save" class="quick"><?= csrf_field() ?><input type="hidden" name="back" value="dashboard"><input type="hidden" name="task_date" value="<?= $today ?>"><input name="title" required maxlength="255" placeholder="Add a task for today" aria-label="New task"><button class="btn primary icon-only" aria-label="Add task"><?= icon('plus') ?></button></form>
<?php if ($tasks): ?><div class="progress"><?= meter($done / count($tasks) * 100) ?><small><?= "$done of " . count($tasks) ?> done</small></div><?php else: echo none('Your list is empty. Add the first thing you want done today.'); endif ?>
<ul class="rows"><?php foreach ($tasks as $t): ?><li class="<?= $t['done'] ? 'done' : '' ?>"><?= tick_button('tasks', $t, 'dashboard') ?><a href="?p=tasks&amp;a=edit&amp;id=<?= $t['id'] ?>"><?= e($t['title']) ?></a><?php
if (!$t['done'] && $t['task_date'] && $t['task_date'] < $today) echo badge('from ' . d($t['task_date'], 'j M'), 'warn');
if (!$t['done'] && $t['priority'] === 'high') echo badge('High', 'bad'); ?></li><?php endforeach ?></ul>
<?php $taskHtml = ob_get_clean();

ob_start(); ?>
<?php if ($late): ?><ul class="rows late-rows"><?php foreach ($late as $r): ?><li><?= tick_button('reminders', $r, 'dashboard') ?><a href="?p=reminders&amp;a=edit&amp;id=<?= $r['id'] ?>"><?= e($r['title']) ?></a><?= badge(d($r['due_at'], substr($r['due_at'], 0, 10) === $today ? 'H:i' : 'j M'), 'warn') ?></li><?php endforeach ?></ul><?php endif ?>
<?= agenda_list($items) ?: ($late ? '' : none('Your day is clear.')) ?>
<h3>Next 7 days</h3><?= agenda_list($soon, true) ?: none('Nothing planned.', '?p=events&a=new', 'Add to your schedule') ?>
<?php $dayHtml = ob_get_clean(); ?>
<?php if (!$own) { $wl = ''; foreach (alerts() as [$i, $ar, $t, $n, $u]) $wl .= '<li class="a-' . $ar . '"><span class="tile">' . icon($i) . '</span><a href="' . e($u) . '">' . e($t) . '<small>' . e($n) . '</small></a></li>'; } ?>
<div class="dash">
<?= $own ? '' : card('Needs attention', $wl ? "<ul class=\"people\">$wl</ul>" : none('You are up to date.'), 'w4') ?>
<?php if ($money): ?><?= card('Income and spending', cash_chart(6), 'w8', '?p=money', 'Money overview') ?><?php endif; if ($plan): ?>
<?= card('Schedule', $dayHtml, 'w4 a-plan', '?p=calendar', 'Calendar') ?>
<?= card('Tasks for today', $taskHtml, 'w4 a-plan', '?p=tasks') ?><?php endif; if ($money): ?>
<?= card('Where money went this month', split_chart(spend_split(date('Y-m-01'), date('Y-m-t'))), 'w4', '?p=expenses') ?>
<?= card('Spending limits', limit_list(), 'w4', '?p=limits') ?>
<?= card('Owed to me', debt_list('owed'), 'w4', '?p=debts_owed') ?>
<?= card('Debts I owe', debt_list('owe'), 'w4', '?p=debts_owe') ?>
<?= card(sees('life') ? 'Savings and goals' : 'Savings', savings_list(2) . (sees('life') ? goal_list(2) : ''), 'w4', '?p=savings') ?><?php endif ?>
</div>
