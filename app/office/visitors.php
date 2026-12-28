<?php
$spans = ['7' => '7 days', '30' => '30 days', '90' => '90 days', '365' => '12 months']; $n = isset($spans[$_GET['d'] ?? '']) ? (string) $_GET['d'] : '30';
$v = visit_report(date('Y-m-d', strtotime('-' . ($n - 1) . ' day')), date('Y-m-d')); $people = (int) $v['now']['people'];
$ch = function (int $a, int $b) use ($n): string { if (!$b) return $a ? '<small>No visits before this to compare</small>' : ''; $p = (int) round(($a - $b) / $b * 100); return '<small>' . ($p === 0 ? 'Same as' : abs($p) . '% ' . ($p > 0 ? 'more' : 'less') . ' than') . ' the ' . $n . ' days before</small>'; };
$bars = function (array $list, string $none): string {
    if (!$list) return none($none);
    $top = max(array_column($list, 'n')); $h = '<ul class="bars">';
    foreach ($list as $r) $h .= '<li><span>' . e($r['label'] ?? $r['k']) . '</span><b>' . number_format((float) $r['n']) . '</b><i><u style="width:' . round($r['n'] / $top * 100, 1) . '%"></u></i></li>';
    return "$h</ul>";
};
$named = fn(array $l) => array_map(fn($r) => $r + ['label' => $r['k'] === 'home' ? 'Home page' : (trim(explode(' | ', (string) $r['t'])[0]) ?: $r['k'])], $l);
// up to 45 bars: longer spans are added up by week or month
$days = $v['days']; $bin = []; foreach ($days as $d => $c) { $k = $n === '365' ? substr($d, 0, 7) : ($n === '90' ? date('Y-m-d', strtotime('monday this week', strtotime($d))) : $d); $bin[$k] = ($bin[$k] ?? 0) + $c; }
$lab = fn(string $k) => $n === '365' ? date('F Y', strtotime("$k-01")) : ($n === '90' ? 'Week of ' . d($k, 'j M') : d($k, 'D j M'));
$top = max(4, nice(max($bin)));
$chart = '<div class="plot">' . grid_lines($top) . '<div class="cols2 one">'; foreach ($bin as $k => $c) $chart .= '<span class="grp" tabindex="0" aria-label="' . e($lab($k) . ': ' . $c) . '"><i class="c1" style="height:' . round($c / $top * 100, 2) . '%"></i><span class="tip"><b>' . number_format($c) . ($c === 1 ? ' visitor' : ' visitors') . '</b>' . e($lab($k)) . '</span></span>';
$chart .= '</div></div><div class="xs ends"><span>' . e($lab(array_key_first($bin))) . '</span><span>' . e($n === '365' || $n === '90' ? $lab(array_key_last($bin)) : 'Today') . '</span></div>';
$langs = ['en' => 'English', 'sw' => 'Swahili', 'ar' => 'Arabic']; $wins = array_sum($v['wins']);
?>
<div class="head"><?= head_tile() ?><div class="ht"><h1>Visitors</h1><p class="muted">Who comes to your website, and what makes them get in touch.</p></div><div class="actions"><?= post_button('?p=visitors&a=switch', setting('visits_off') === '1' ? 'Start counting' : 'Stop counting', setting('visits_off') === '1' ? 'eye' : 'x') ?></div></div>
<?php if (setting('visits_off') === '1'): ?><p class="flash bad"><?= icon('circle-alert') ?><span>Counting is off, so new visits are not added.</span></p><?php endif ?>
<p class="chips"><?php foreach ($spans as $k => $l): ?><a href="?p=visitors&amp;d=<?= $k ?>"<?= (string) $k === $n ? ' aria-current="true"' : '' ?>><?= $l ?></a><?php endforeach ?></p>
<section class="figures"><div><span>Visitors</span><b><?= number_format($people) ?></b><?= $ch($people, (int) $v['was']['people']) ?></div><div><span>Pages opened</span><b><?= number_format((float) $v['now']['views']) ?></b><?= $ch((int) $v['now']['views'], (int) $v['was']['views']) ?></div><div><span>Got in touch</span><b><?= number_format($wins) ?></b><?= $ch($wins, (int) $v['was']['wins']) ?></div><div><span>Got in touch, of every 100 visitors</span><b><?= $people ? round(min(100, $wins / $people * 100), 1) : '–' ?></b></div></section>
<div class="dash">
<?= card('Visitors' . ($n === '365' ? ' each month' : ($n === '90' ? ' each week' : ' each day')), $people ? $chart : none('Nobody has visited in this time. Your own visits are not counted.'), 'w8') ?>
<?= card('How they got in touch', $bars(array_map(fn($k) => ['k' => $k, 'label' => WINS[$k][0], 'n' => $v['wins'][$k]], array_keys($v['wins'])), 'Messages, requests and WhatsApp clicks will appear here.'), 'w4') ?>
<?= card('Pages people open', $bars($named($v['pages']), 'No pages opened yet.'), 'w4') ?>
<?= card('Pages that bring requests', $bars($named($v['winpages']), 'The page someone was on when they got in touch will appear here.'), 'w4') ?>
<?= card('Where they come from', $bars($v['src'], 'Google, WhatsApp, Facebook and others will appear here.'), 'w4') ?>
<?= card('Device', $bars($v['dev'], 'Phones, computers and tablets.'), 'w4') ?>
<?= card('Language', $bars(array_map(fn($r) => $r + ['label' => $langs[$r['k']] ?? $r['k']], $v['lang']), 'The language they read your website in.'), 'w4') ?>
<?= card('Privacy', '<p>No cookies and no addresses are kept. A person who comes back on another day is counted again, robots and your own devices are left out, and so is anyone whose browser asks not to be counted.</p>', 'w4') ?>
</div>
