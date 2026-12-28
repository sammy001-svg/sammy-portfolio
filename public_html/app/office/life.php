<?php
$n = net_position();
$types = [];
foreach (rows('SELECT category, value, currency FROM {assets}') as $r) $types[$r['category']] = ($types[$r['category']] ?? 0) + in_base($r['value'], $r['currency']);
arsort($types);
$open = rows('SELECT a.id, a.name, COALESCE(SUM(s.percent),0) p FROM {assets} a LEFT JOIN {shares} s ON s.asset_id=a.id GROUP BY a.id, a.name HAVING p<100 ORDER BY p, a.name LIMIT 6');
$photos = rows('SELECT * FROM {gallery} ORDER BY id DESC LIMIT 6');
$own = array_values(array_filter([['Assets', $n['assets'], 7], ['Savings', $n['savings'], 3], ['Owed to me', $n['owed'], 1]], fn($x) => $x[1] > 0));
echo welcome('Life', 'What you are building, and the people you are building it for.', act('?p=goals&a=new', 'target', 'Add a goal', 'life') . act('?p=assets&a=new', 'landmark', 'Add an asset', 'money') . act('?p=gallery&a=new', 'images', 'Add photos', 'site'));
$worth = '<p class="big num">' . ($n['net'] < 0 ? '−' : '') . e(money(abs($n['net']))) . '</p>' . ($own ? split_chart($own) : none('Add your assets and savings to see your net worth.', '?p=assets&a=new', 'Add an asset')) . ($n['owe'] > 0 ? '<p class="minus"><span>Less debts I owe</span><b>−' . e(money($n['owe'])) . '</b></p>' : '');
$tl = '';
foreach ($types as $t => $v) $tl .= '<div class="limit"><p><span>' . e($t) . '</span><b>' . e(money($v)) . '</b></p>' . meter($n['assets'] > 0 ? min(99.9, $v / $n['assets'] * 100) : 0) . '</div>';
$bl = '';
foreach ($open as $r) $bl .= '<li><span class="tile">' . icon('landmark') . '</span><a href="?p=assets&amp;a=view&amp;id=' . $r['id'] . '">' . e($r['name']) . '<small>' . (100 - $r['p']) . '% has no beneficiary</small></a></li>';
$pl = '';
foreach ($photos as $r) $pl .= '<a href="?p=gallery"><img loading="lazy" src="' . e(img_src($r['photo'], true)) . '" alt="' . e($r['caption'] ?: 'Family photo') . '"></a>';
?>
<div class="dash">
<?= sees('money') ? card('Net worth', $worth, 'w4') : '' ?>
<?= card('Long-term goals', goal_list(6), 'w4', '?p=goals') ?>
<?= card('Birthdays', birthday_list(), 'w4', '?p=family', 'Family') ?>
<?= card('Assets by type', $tl ?: none('No assets recorded.', '?p=assets&a=new', 'Add an asset'), 'w4', '?p=assets') ?>
<?= card('Assets without a full beneficiary', $bl ? "<ul class=\"people\">$bl</ul>" : none($types ? 'Every asset is fully assigned.' : 'Assets you add will be checked here.'), 'w4', '?p=beneficiaries', 'Beneficiaries') ?>
<?= card('Family gallery', $pl ? "<div class=\"mini-photos\">$pl</div>" : none('No photos yet.', '?p=gallery&a=new', 'Add photos'), 'w4', '?p=gallery') ?>
</div>
