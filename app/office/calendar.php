<?php
$mo = month_param() ?: date('Y-m');
$first = new DateTimeImmutable("$mo-01");
$start = $first->modify('monday this week');
$end = $first->modify('last day of this month')->modify('sunday this week')->modify('+1 day');
$by = [];
foreach (my_agenda($start, $end) as $x) $by[$x['at']->format('Y-m-d')][] = $x;
$nav = fn(string $o) => '?p=calendar&amp;m=' . $first->modify($o)->format('Y-m');
?>
<div class="head"><?= head_tile() ?><div class="ht"><h1><?= $first->format('F Y') ?></h1></div><div class="actions"><a class="btn icon-only" href="<?= $nav('-1 month') ?>" aria-label="Previous month"><?= icon('chevron-left') ?></a><a class="btn" href="?p=calendar">This month</a><a class="btn icon-only" href="<?= $nav('+1 month') ?>" aria-label="Next month"><?= icon('chevron-right') ?></a><?php if (sees('plan')): ?><a class="btn primary" href="?p=events&amp;a=new"><?= icon('plus') ?>Add to schedule</a><?php endif ?></div></div>
<div class="cal"><?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $n): ?><b class="dow"><?= $n ?></b><?php endforeach ?>
<?php for ($x = $start; $x < $end; $x = $x->modify('+1 day')): $k = $x->format('Y-m-d'); ?><div class="day<?= $x->format('Y-m') !== $mo ? ' out' : '' ?><?= $k === date('Y-m-d') ? ' today' : '' ?><?= isset($by[$k]) ? ' has' : '' ?>"><<?= sees('plan') ? "a href=\"?p=events&amp;a=new&amp;start_at=$k\" aria-label=\"Add to " . $x->format('j F') . '"' : 'span' ?> class="dn"><span class="long"><?= $x->format('D ') ?></span><?= $x->format('j') ?></<?= sees('plan') ? 'a' : 'span' ?>>
<?php foreach ($by[$k] ?? [] as $i): ?><a class="ev k-<?= $i['kind'] ?>" href="<?= e($i['url']) ?>" title="<?= e($i['title']) ?>"><?= $i['allDay'] ? '' : '<time>' . $i['at']->format('H:i') . '</time> ' ?><?= e($i['title']) ?></a><?php endforeach ?></div><?php endfor ?></div>
<p class="legend"><?php foreach (['event' => 'Schedule', 'reminder' => 'Reminder', 'task' => 'Task', 'money' => 'Payment', 'birthday' => 'Birthday', 'goal' => 'Goal'] as $k => $l): ?><span class="k-<?= $k ?>"><?= $l ?></span><?php endforeach ?></p>
