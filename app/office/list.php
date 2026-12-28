<?php
[$w, $args] = list_where($m);
$key = $m['key'];
$per = 50;
$n = (int) val("SELECT COUNT(*) FROM {{$m['table']}} WHERE $w", $args);
$pages = max(1, (int) ceil($n / $per));
$pg = min($pages, max(1, (int) ($_GET['pg'] ?? 1)));
$list = rows("SELECT * FROM {{$m['table']}} WHERE $w ORDER BY {$m['order']} LIMIT $per OFFSET " . ($pg - 1) * $per, $args);
$filtered = ($_GET['q'] ?? '') !== '' || array_filter($m['filters'], fn($f) => ($_GET["f_$f"] ?? '') !== '');
$isDebt = $m['table'] === 'debts';
$qs = fn(array $x) => '?' . http_build_query(array_filter($x + array_filter($_GET, 'is_string'), fn($v) => $v !== null));
?>
<div class="head"><?= head_tile() ?><div class="ht"><h1><?= e($m['title']) ?></h1><?php if (isset($m['intro'])): ?><p class="muted"><?= e($m['intro']) ?></p><?php endif ?></div>
<div class="actions"><?php if ($n): ?><a class="btn" href="<?= e($qs(['a' => 'export', 'pg' => null])) ?>"><?= icon('download') ?>Export</a><?php endif ?><a class="btn primary" href="?p=<?= $key ?>&amp;a=new"><?= icon('plus') ?>Add <?= e($m['one']) ?></a></div></div>

<?php if ($key === 'letters'): ?><p class="chips"><span class="muted">Start from:</span><?php foreach (letter_templates() as $k => [$l]): ?><a href="?p=letters&amp;a=new&amp;tpl=<?= $k ?>"><?= e($l) ?></a><?php endforeach ?></p><?php endif ?>

<?php if (isset($m['date'])): $mo = month_param(); $cm = $mo ?: date('Y-m'); $t0 = strtotime("$cm-01");
[$f, $t] = $mo ? ["$mo-01", date('Y-m-t', $t0)] : ['1900-01-01', '2200-12-31'];
$cat = $key === 'expenses' ? 'category' : 'source'; $by = [];
foreach (rows("SELECT `$cat` c, currency, SUM(amount) s FROM {{$key}} WHERE `{$m['date']}` BETWEEN ? AND ? GROUP BY `$cat`, currency", [$f, $t]) as $r) $by[$r['c']] = ($by[$r['c']] ?? 0) + in_base($r['s'], $r['currency']);
arsort($by); $sum = array_sum($by); ?>
<div class="monthnav"><a class="btn icon-only" aria-label="Previous month" href="<?= e($qs(['m' => date('Y-m', strtotime('-1 month', $t0)), 'pg' => null])) ?>"><?= icon('chevron-left') ?></a><strong><?= $mo ? date('F Y', $t0) : 'All time' ?></strong><a class="btn icon-only" aria-label="Next month" href="<?= e($qs(['m' => date('Y-m', strtotime('+1 month', $t0)), 'pg' => null])) ?>"><?= icon('chevron-right') ?></a><a class="btn" href="<?= e($qs(['m' => $mo ? 'all' : date('Y-m'), 'pg' => null])) ?>"><?= $mo ? 'All time' : 'This month' ?></a></div>
<div class="cols"><section class="card"><h2>Total</h2><p class="big"><?= money($sum) ?></p>
<?php if ($key === 'expenses'): foreach (limit_status() as $l): ?><div class="limit"><p><span><?= e($l['label']) ?></span><span><?= money($l['spent']) ?> of <?= money($l['amount']) ?><?= $l['pct'] > 100 ? ' ' . badge('Over limit', 'bad') : '' ?></span></p><?= meter($l['pct'], true) ?></div><?php endforeach ?><p><a href="?p=limits">Manage limits</a></p><?php endif ?></section>
<section class="card"><h2>By <?= $cat ?></h2><?php if (!$by): ?><p class="muted">Nothing recorded for this period.</p><?php endif; foreach ($by as $c => $s): ?><div class="limit"><p><span><?= e($c) ?></span><span><?= money($s) ?></span></p><?= meter($sum ? $s / $sum * 100 : 0, false) ?></div><?php endforeach ?></section></div>
<?php endif ?>

<?php if ($key === 'assets' && $n): $tot = 0; foreach (rows('SELECT value, currency FROM {assets}') as $r) $tot += in_base($r['value'], $r['currency']); ?><p>Total value of assets: <b><?= money($tot) ?></b></p><?php endif ?>

<?php if (($m['search'] || $m['filters']) && ($n || $filtered)): ?><form class="filters" method="get"><input type="hidden" name="p" value="<?= $key ?>"><?php if (isset($_GET['m'])): ?><input type="hidden" name="m" value="<?= e($_GET['m']) ?>"><?php endif ?>
<?php if ($m['search']): ?><input type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Search" aria-label="Search"><?php endif ?>
<?php foreach ($m['filters'] as $f): $def = $m['fields'][$f]; $o = $def[0] === 'checkbox' ? ['0' => "Not {$def[1]}", '1' => $def[1]] : options($def); ?><select name="f_<?= $f ?>" aria-label="<?= e($def[1]) ?>"><option value="">Any <?= e(strtolower($def[1])) ?></option><?php foreach ($o as $k => $l): ?><option value="<?= e($k) ?>"<?= ($_GET["f_$f"] ?? '') === (string) $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach ?></select><?php endforeach ?>
<button class="btn">Filter</button><?php if ($filtered): ?><a class="btn" href="?p=<?= $key ?>">Clear</a><?php endif ?></form><?php endif ?>

<?php if (!$list): ?><div class="empty"><span class="tile big"><?= icon($m['icon']) ?></span><p><?= $filtered ? 'Nothing matches that search.' : 'Nothing here yet.' ?></p><?php if (!$filtered): ?><a class="btn primary" href="?p=<?= $key ?>&amp;a=new"><?= icon('plus') ?>Add <?= e($m['one']) ?></a><?php endif ?></div>
<?php else: ?><div class="scroll"><table class="stackable"><thead><tr><?= isset($m['tick']) ? '<th><span class="sr">Done</span></th>' : '' ?><?php foreach ($m['list'] as $f): ?><th<?= in_array($m['fields'][$f][0], ['money', 'number'], true) ? ' class="r"' : '' ?>><?= e($m['fields'][$f][1]) ?></th><?php endforeach ?>
<?= $isDebt ? '<th class="r">Balance</th><th>Next payment</th>' : '' ?><?= $key === 'savings' ? '<th>Progress</th>' : '' ?><?= $key === 'goals' ? '<th>Progress</th>' : '' ?><th><span class="sr">Actions</span></th></tr></thead><tbody>
<?php foreach ($list as $r): $open = "?p=$key&amp;a=" . ($m['children'] || isset($m['detail']) ? 'view' : 'edit') . "&amp;id={$r['id']}"; $firstText = true; ?>
<tr class="<?= !empty($r['done']) ? 'done' : '' ?>"><?= isset($m['tick']) ? '<td class="tk">' . tick_button($key, $r) . '</td>' : '' ?>
<?php foreach ($m['list'] as $f): $ty = $m['fields'][$f][0]; $c = cell($m, $f, $r); if ($firstText && !in_array($ty, ['image', 'money'], true)) { $c = (in_array($f, ['person', 'name', 'to_name'], true) && in_array($key, ['debts_owe', 'debts_owed', 'beneficiaries', 'testimonials'], true) ? avatar($r[$f]) : '') . "<a class=\"main-link\" href=\"$open\">" . ($c ?: 'Open') . '</a>'; $firstText = false; $cls = 'lead'; } else $cls = $ty === 'image' ? 'pic' : (in_array($ty, ['money', 'number'], true) ? 'r' : ''); ?><td data-label="<?= e($m['fields'][$f][1]) ?>" class="<?= $cls ?>"><?= $c ?></td><?php endforeach ?>
<?php if ($isDebt): $s = debt_state($r); ?><td data-label="Balance" class="r num"><?= money($s['balance'], $r['currency']) ?></td><td data-label="Next payment"><?= $s['next'] && $r['status'] === 'open' ? money($s['next']['remaining'], $r['currency']) . ', ' . d($s['next']['due_date'], 'j M Y') . ' ' . ($s['next']['state'] === 'overdue' ? badge('overdue', 'bad') : '') : '<span class="muted">–</span>' ?></td><?php endif ?>
<?php if ($key === 'savings'): $t = saving_total((int) $r['id']); ?><td data-label="Progress" class="prog"><?= money($t, $r['currency']) . meter($r['target'] > 0 ? $t / $r['target'] * 100 : 0) ?></td><?php endif ?>
<?php if ($key === 'goals'): [$dn, $gn, $pc] = goal_progress((int) $r['id']); ?><td data-label="Progress" class="prog"><?= "$dn of $gn steps" . meter($pc) ?></td><?php endif ?>
<td class="act"><?php if ($key === 'letters'): ?><a class="btn icon-only" target="_blank" href="?p=letters&amp;a=print&amp;id=<?= $r['id'] ?>" aria-label="Print" title="Print or save as PDF"><?= icon('printer') ?></a><?php endif ?><a class="btn icon-only" href="?p=<?= $key ?>&amp;a=edit&amp;id=<?= $r['id'] ?>" aria-label="Edit" title="Edit"><?= icon('pencil') ?></a><?= post_button("?p=$key&a=delete&id={$r['id']}", 'Delete', 'trash-2', 'btn icon-only', 'Delete this ' . $m['one'] . ($m['children'] ? ' and everything recorded under it' : '') . '? This cannot be undone.') ?></td></tr>
<?php endforeach ?></tbody></table></div>
<?php if ($pages > 1): ?><p class="pager"><?php if ($pg > 1): ?><a class="btn" href="<?= e($qs(['pg' => $pg - 1])) ?>">Newer</a><?php endif ?><span class="muted">Page <?= $pg ?> of <?= $pages ?></span><?php if ($pg < $pages): ?><a class="btn" href="<?= e($qs(['pg' => $pg + 1])) ?>">Older</a><?php endif ?></p><?php endif ?>
<?php endif ?>
