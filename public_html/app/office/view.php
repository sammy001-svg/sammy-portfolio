<?php
$key = $m['key']; $id = (int) $rec['id'];
$names = array_keys($m['fields']);
$isDebt = $m['table'] === 'debts';
$s = $isDebt ? debt_state($rec) : null;
?>
<div class="head"><?= head_tile() ?><div class="ht"><p class="crumb"><a href="?p=<?= $key ?>"><?= icon('chevron-left') ?><?= e($m['title']) ?></a></p><h1><?= e($rec[$names[0]]) ?></h1></div>
<div class="actions"><?php if ($key === 'debts_owed' && $rec['phone'] && $s['balance'] > 0): ?><a class="btn wa" target="_blank" rel="noopener" href="<?= e(wa($rec['phone'], debt_message($rec, $s))) ?>"><?= icon('whatsapp') ?>WhatsApp</a><?php endif ?>
<?php if ($key === 'debts_owed' && $s['balance'] > 0) { if (msisdn($rec['phone'])) echo post_button("?p=outbox&a=debt&id=$id", 'Send SMS', 'smartphone', 'btn', "Send {$rec['person']} a payment reminder by SMS now?", ['by' => 'sms']); if ($rec['email']) echo post_button("?p=outbox&a=debt&id=$id", 'Send email', 'mail', 'btn', "Send {$rec['person']} a payment reminder by email now?", ['by' => 'email']); } ?>
<a class="btn" href="?p=<?= $key ?>&amp;a=edit&amp;id=<?= $id ?>"><?= icon('pencil') ?>Edit</a></div></div>

<?php if ($isDebt): ?><section class="figures"><div><span>Total</span><b><?= money($s['total'], $rec['currency']) ?></b></div><div><span>Paid</span><b><?= money($s['paid'], $rec['currency']) ?></b></div><div><span>Balance</span><b><?= money($s['balance'], $rec['currency']) ?></b></div><div><span>Next payment</span><b><?= $s['next'] ? d($s['next']['due_date']) : '–' ?></b><?= $s['overdue'] > 0 ? badge(money($s['overdue'], $rec['currency']) . ' overdue', 'bad') : '' ?></div></section><?= meter($s['total'] > 0 ? $s['paid'] / $s['total'] * 100 : 0) ?>
<?php elseif ($key === 'savings'): $t = saving_total($id); $gap = max(0, $rec['target'] - $t); ?><section class="figures"><div><span>Saved</span><b><?= money($t, $rec['currency']) ?></b></div><div><span>Target</span><b><?= money($rec['target'], $rec['currency']) ?></b></div><div><span>Still to save</span><b><?= money($gap, $rec['currency']) ?></b></div>
<?php if ($gap > 0 && $rec['target_date'] && $rec['target_date'] > date('Y-m-d')): $mn = max(1, (strtotime($rec['target_date']) - time()) / 2629800); ?><div><span>To reach it by <?= d($rec['target_date'], 'M Y') ?></span><b><?= money(ceil($gap / $mn), $rec['currency']) ?> a month</b></div><?php endif ?></section><?= meter($rec['target'] > 0 ? $t / $rec['target'] * 100 : 0) ?>
<?php elseif ($key === 'goals'): [$dn, $n, $pc] = goal_progress($id); ?><p><?= $n ? "$dn of $n steps done" : 'Break this goal into steps below. Progress is measured by the steps you finish.' ?></p><?= meter($pc) ?><?php endif ?>

<div class="stack">
<?php foreach ($m['children'] as $ck => $fk): $c = module($ck); $kids = $ck === 'installments' ? $s['plan'] : rows("SELECT * FROM {{$c['table']}} WHERE `$fk`=? ORDER BY {$c['order']}", [$id]); ?>
<section class="card"><header><h2><?= e($c['title']) ?></h2><?php
if ($ck === 'installments') { if ($s['balance'] > 0) echo '<a class="btn" href="?p=' . $key . '&amp;a=plan&amp;id=' . $id . '">' . icon('calendar-days') . ($kids ? 'New plan' : 'Create a plan') . '</a>'; }
elseif ($ck !== 'shares' || val('SELECT COUNT(*) FROM {beneficiaries}')) echo '<a class="btn primary" href="?p=' . $ck . '&amp;a=new&amp;' . $fk . '=' . $id . '">' . icon('plus') . 'Add ' . e($c['one']) . '</a>'; ?></header>
<?php if ($ck === 'shares'): $sum = array_sum(array_column($kids, 'percent')); ?><p class="muted"><?= (float) $sum ?>% shared, <?= 100 - $sum ?>% not assigned.</p><?php endif ?>
<?php if ($ck === 'installments'): $ps = array_sum(array_column($kids, 'amount')); if ($kids && abs($ps - $s['total']) > 0.01): ?><p class="flash bad"><?= icon('circle-alert') ?>The plan adds up to <?= money($ps, $rec['currency']) ?>, but the debt is <?= money($s['total'], $rec['currency']) ?>. Create the plan again or edit the instalments.</p><?php endif; endif ?>
<?php if ($kids): ?><div class="scroll"><table class="stackable"><thead><tr><?= isset($c['tick']) ? '<th><span class="sr">Done</span></th>' : '' ?><?php foreach ($c['list'] as $f): ?><th<?= in_array($c['fields'][$f][0], ['money', 'number'], true) ? ' class="r"' : '' ?>><?= e($c['fields'][$f][1]) ?></th><?php endforeach ?><?= $ck === 'installments' ? '<th>Status</th>' : '' ?><th><span class="sr">Actions</span></th></tr></thead><tbody>
<?php foreach ($kids as $r): ?><tr class="<?= !empty($r['done']) ? 'done' : '' ?>"><?= isset($c['tick']) ? '<td class="tk">' . tick_button($ck, $r) . '</td>' : '' ?><?php foreach ($c['list'] as $n => $f): ?><td data-label="<?= e($c['fields'][$f][1]) ?>" class="<?= in_array($c['fields'][$f][0], ['money', 'number'], true) ? 'r' : '' ?><?= $n ? '' : ' lead' ?>"><?= cell($c, $f, $r) ?></td><?php endforeach ?>
<?php if ($ck === 'installments'): ?><td data-label="Status"><?= badge(ucfirst($r['state']) . ($r['state'] === 'part paid' || ($r['state'] === 'overdue' && $r['remaining'] < $r['amount']) ? ', ' . money($r['remaining'], $rec['currency']) . ' left' : ''), tone($r['state'])) ?></td><?php endif ?>
<td class="act"><a class="btn icon-only" href="?p=<?= $ck ?>&amp;a=edit&amp;id=<?= $r['id'] ?>" aria-label="Edit" title="Edit"><?= icon('pencil') ?></a><?= post_button("?p=$ck&a=delete&id={$r['id']}", 'Delete', 'trash-2', 'btn icon-only', "Delete this {$c['one']}?") ?></td></tr><?php endforeach ?></tbody></table></div><?php endif ?>

<?php if (!$kids): ?><p class="none">Nothing here yet.</p><?php endif ?>
<?php if ($ck === 'shares' && !val('SELECT COUNT(*) FROM {beneficiaries}')): ?><p class="muted">Add the person first under <a href="?p=beneficiaries&amp;a=new">Beneficiaries</a>, then give them a share here.</p><?php endif ?>
</section><?php endforeach ?>

<section class="card"><h2>Details</h2><dl><?php foreach ($m['fields'] as $f => $def): if ($f === $names[0] || in_array($rec[$f], ['', null], true) || $def[0] === 'currency' || ($def[0] === 'money' && !(float) $rec[$f])) continue; ?><div><dt><?= e($def[1]) ?></dt><dd><?php
if ($def[0] === 'textarea') echo rich($rec[$f]); elseif ($def[0] === 'pdf') echo '<a target="_blank" href="' . e(img_src($rec[$f], true)) . '">Open document</a>'; else echo cell($m, $f, $rec); ?></dd></div><?php endforeach ?></dl></section>
</div>
