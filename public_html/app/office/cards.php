<?php
// Pieces shared by the dashboards.
const KIND_ICON = ['event' => 'calendar-clock', 'reminder' => 'bell', 'money' => 'hand-coins', 'birthday' => 'cake', 'goal' => 'target', 'task' => 'square-check-big'];

function card(string $title, string $body, string $cls = '', string $link = '', string $linkText = 'View all'): string
{
    return '<section class="card ' . $cls . '"><header><h2>' . e($title) . '</h2>' . ($link ? '<a href="' . e($link) . '">' . e($linkText) . '</a>' : '') . "</header>$body</section>";
}
function none(string $text, string $url = '', string $label = ''): string
{
    return '<p class="none">' . e($text) . ($url ? ' <a href="' . e($url) . '">' . e($label) . '</a>' : '') . '</p>';
}

/** White trend line inside a coloured tile. */
function spark(array $v): string
{
    if (count(array_filter($v)) < 2) return '';
    [$lo, $hi] = [min(0, min($v)), max($v)];
    $p = [];
    foreach (array_values($v) as $i => $x) $p[] = round($i / (count($v) - 1) * 120, 1) . ' ' . round(34 - ($x - $lo) / max(1, $hi - $lo) * 30, 1);
    return '<svg class="spark" viewBox="0 0 120 36" preserveAspectRatio="none" aria-hidden="true"><path class="fill" d="M' . implode('L', $p) . 'L120 36L0 36Z"/><path d="M' . implode('L', $p) . '"/></svg>';
}

function tile(string $cls, string $icon, string $label, string $value, string $note, string $link, array $trend = []): string
{
    return "<a class=\"kpi $cls\" href=\"" . e($link) . '"><span class="kl">' . icon($icon) . e($label) . '</span><b>' . e($value) . '</b><small>' . e($note) . '</small>' . spark($trend) . '</a>';
}

/** The four headline figures. */
function money_tiles(): string
{
    [$f, $t] = [date('Y-m-01'), date('Y-m-d')];
    $end = date('Y-m-t');
    $pf = date('Y-m-01', strtotime('first day of last month'));
    $pt = date('Y-m-', strtotime($pf)) . sprintf('%02d', min((int) date('j'), (int) date('t', strtotime($pf))));
    [$in, $out] = [total('incomes', 'received_on', $f, $end), total('expenses', 'spent_on', $f, $end)];
    $cmp = function (string $tb, string $c) use ($f, $t, $pf, $pt) {
        [$now, $was] = [total($tb, $c, $f, $t), total($tb, $c, $pf, $pt)];
        if ($was <= 0) return 'Nothing by this day last month';
        $p = round(($now - $was) / $was * 100);
        return $p == 0 ? 'Same as this day last month' : abs($p) . '% ' . ($p > 0 ? 'more' : 'less') . ' than this day last month';
    };
    $m = cash_months(6);
    $n = net_position();
    $left = $in - $out;
    return '<section class="kpis" aria-label="Key figures">'
        . tile('k-in', 'trending-up', 'Income this month', money($in), $cmp('incomes', 'received_on'), '?p=incomes', array_column($m, 'in'))
        . tile('k-out', 'wallet', 'Spent this month', money($out), $cmp('expenses', 'spent_on'), '?p=expenses', array_column($m, 'out'))
        . tile('k-left', 'piggy-bank', 'Left this month', ($left < 0 ? '−' : '') . money(abs($left)), $in > 0 ? ($left >= 0 ? round($left / $in * 100) . '% of income kept' : 'You have spent more than you earned') : 'No income recorded yet', '?p=money', array_map(fn($x) => $x['in'] - $x['out'], $m))
        . (!sees('life') ? '' : tile('k-net', 'landmark', 'Net worth', ($n['net'] < 0 ? '−' : '') . money(abs($n['net'])), 'Assets, savings and money owed, less debts', '?p=life')) . '</section>';
}

function short(float $n): string { return $n >= 1e6 ? round($n / 1e6, 2) . 'M' : ($n >= 1000 ? round($n / 1000, 2) . 'k' : (string) round($n)); }

/** Round the top of the axis up to a tidy number. */
function nice(float $v): float
{
    if ($v <= 0) return 1;
    $p = 10 ** floor(log10($v));
    foreach ([1, 1.2, 1.6, 2, 2.4, 3, 4, 5, 6, 8, 10] as $s) if ($s * $p >= $v) return $s * $p;
    return 10 * $p;
}
function grid_lines(float $top): string
{
    $h = '';
    foreach ([1, .75, .5, .25, 0] as $k) $h .= '<span class="gl" style="bottom:' . $k * 100 . '%"><em>' . short($top * $k) . '</em></span>';
    return $h;
}

function cash_chart(int $n): string
{
    $m = cash_months($n);
    if (!array_sum(array_column($m, 'in')) && !array_sum(array_column($m, 'out'))) return none('Your income and spending will appear here month by month.', '?p=incomes&a=new', 'Add income');
    $top = nice(max(max(array_column($m, 'in')), max(array_column($m, 'out'))));
    $h = '<p class="key"><span><i class="c3"></i>Income</span><span><i class="c2"></i>Spending</span></p><div class="plot">' . grid_lines($top) . '<div class="cols2">';
    $t = '';
    foreach ($m as $k => $v) {
        $lab = date('F Y', strtotime("$k-01"));
        $h .= '<a class="grp" href="?p=expenses&amp;m=' . $k . '" aria-label="' . e("$lab: income " . money($v['in']) . ', spending ' . money($v['out'])) . '"><i class="c3" style="height:' . round($v['in'] / $top * 100, 2) . '%"></i><i class="c2" style="height:' . round($v['out'] / $top * 100, 2) . '%"></i><span class="tip"><b>' . e($lab) . '</b><span><i class="c3"></i>' . e(money($v['in'])) . '</span><span><i class="c2"></i>' . e(money($v['out'])) . '</span></span></a>';
        $t .= '<tr><td>' . e($lab) . '</td><td class="r num">' . e(money($v['in'])) . '</td><td class="r num">' . e(money($v['out'])) . '</td></tr>';
    }
    $h .= '</div></div><div class="xs">';
    foreach ($m as $k => $_) $h .= '<span>' . date('M', strtotime("$k-01")) . '</span>';
    return $h . '</div><details class="tbl"><summary>Show as a table</summary><div class="scroll"><table><thead><tr><th>Month</th><th class="r">Income</th><th class="r">Spending</th></tr></thead><tbody>' . $t . '</tbody></table></div></details>';
}

function spend_chart(int $n): string
{
    $days = daily_spend($n);
    if (!array_sum($days)) return none("No spending recorded in the last $n days.", '?p=expenses&a=new', 'Add spending');
    $cap = (float) val("SELECT amount FROM {limits} WHERE period='daily' AND category='' ORDER BY id LIMIT 1");
    $top = nice(max(max($days), $cap));
    $h = ($cap ? '<p class="key"><span><i class="c2"></i>Spending</span><span><i class="dash-key"></i>Daily limit ' . e(money($cap)) . '</span></p>' : '') . '<div class="plot">' . grid_lines($top) . ($cap ? '<span class="cap" style="bottom:' . round($cap / $top * 100, 2) . '%"></span>' : '') . '<div class="cols2 one">';
    foreach ($days as $k => $v) $h .= '<a class="grp" href="?p=expenses&amp;m=' . substr($k, 0, 7) . '" aria-label="' . e(d($k, 'j F') . ': ' . money($v)) . '"><i class="c2" style="height:' . round($v / $top * 100, 2) . '%"></i><span class="tip"><b>' . e(money($v)) . '</b>' . d($k, 'D j M') . '</span></a>';
    return $h . '</div></div><div class="xs ends"><span>' . d(array_key_first($days), 'j M') . '</span><span>Today</span></div>';
}

function split_chart(array $parts): string
{
    $sum = array_sum(array_column($parts, 1));
    if ($sum <= 0) return none('Nothing spent this month yet.');
    $h = '<div class="seg" aria-hidden="true">';
    foreach ($parts as [$l, $v, $c]) $h .= '<i class="c' . $c . '" style="flex:' . round($v / $sum * 1000) . '" title="' . e($l . ': ' . money($v)) . '"></i>';
    $h .= '</div><ul class="legend2">';
    foreach ($parts as [$l, $v, $c]) $h .= '<li><i class="c' . $c . '"></i><span>' . e($l) . '</span><b>' . e(money($v)) . '</b><small>' . round($v / $sum * 100) . '%</small></li>';
    return $h . '</ul>';
}

function limit_list(): string
{
    $h = '';
    foreach (limit_status() as $l) {
        $left = $l['amount'] - $l['spent'];
        $h .= '<div class="limit"><p><span>' . e($l['label']) . '</span><b>' . ($left >= 0 ? e(money($left)) . ' left' : badge(money(-$left) . ' over', 'bad')) . '</b></p>' . meter($l['pct'], true) . '<small>' . e(money($l['spent'])) . ' of ' . e(money($l['amount'])) . '</small></div>';
    }
    return $h ?: none('No limits yet.', '?p=limits&a=new', 'Set a daily limit');
}

function savings_list(int $n = 5): string
{
    $h = '';
    foreach (rows("SELECT * FROM {savings} WHERE status='active' ORDER BY target_date IS NULL, target_date LIMIT $n") as $s) {
        $t = saving_total((int) $s['id']);
        $p = $s['target'] > 0 ? $t / $s['target'] * 100 : 0;
        $h .= '<div class="limit"><p><a href="?p=savings&amp;a=view&amp;id=' . $s['id'] . '">' . e($s['name']) . '</a><b>' . round($p) . '%</b></p>' . meter($p) . '<small>' . e(money($t, $s['currency'])) . ' of ' . e(money($s['target'], $s['currency'])) . ($s['target_date'] ? ', by ' . d($s['target_date'], 'M Y') : '') . '</small></div>';
    }
    return $h ?: none('Nothing to save for yet.', '?p=savings&a=new', 'Add a target');
}

function goal_list(int $n = 5): string
{
    $h = '';
    foreach (rows("SELECT * FROM {goals} WHERE status='active' ORDER BY target_date IS NULL, target_date LIMIT $n") as $g) {
        [$dn, $c, $p] = goal_progress((int) $g['id']);
        $next = val('SELECT title FROM {goal_steps} WHERE goal_id=? AND done=0 ORDER BY due_date IS NULL, due_date, id LIMIT 1', [$g['id']]);
        $h .= '<div class="limit"><p><a href="?p=goals&amp;a=view&amp;id=' . $g['id'] . '">' . e($g['title']) . '</a><b>' . ($c ? "$dn of $c" : '') . '</b></p>' . meter($p) . '<small>' . e($next ? "Next: $next" : ($c ? 'All steps done' : 'No steps yet')) . '</small></div>';
    }
    return $h ?: none('No goals yet.', '?p=goals&a=new', 'Add a goal');
}

function debt_list(string $dir, int $n = 5): string
{
    $h = ''; $i = 0;
    foreach (open_debts() as [$r, $s]) {
        if ($r['direction'] !== $dir || $i++ >= $n) continue;
        $nx = $s['next'];
        $late = $nx && $nx['state'] === 'overdue';
        $h .= '<li>' . avatar($r['person']) . '<a href="?p=debts_' . $dir . '&amp;a=view&amp;id=' . $r['id'] . '">' . e($r['person']) . '<small' . ($late ? ' class="late"' : '') . '>' . ($nx ? e(money($nx['remaining'], $r['currency'])) . ($late ? ' was due ' : ' due ') . d($nx['due_date'], 'j M') : 'No payment date') . '</small></a><b class="num">' . e(money($s['balance'], $r['currency'])) . '</b>'
            . ($dir === 'owed' && $r['phone'] ? '<a class="btn icon-only wa" target="_blank" rel="noopener" aria-label="Send a WhatsApp reminder to ' . e($r['person']) . '" title="Send WhatsApp reminder" href="' . e(wa($r['phone'], debt_message($r, $s))) . '">' . icon('whatsapp') . '</a>' : '') . '</li>';
    }
    return $h ? "<ul class=\"people\">$h</ul>" : none($dir === 'owe' ? 'You do not owe anyone.' : 'Nobody owes you.', "?p=debts_$dir&a=new", $dir === 'owe' ? 'Add a debt' : 'Add someone');
}

function agenda_list(array $items, bool $dated = false): string
{
    $h = ''; $now = new DateTimeImmutable();
    foreach ($items as $x) {
        $past = !$x['allDay'] && $x['at'] < $now;
        $h .= '<li class="k-' . $x['kind'] . ($past ? ' past' : '') . '"><time>' . ($dated ? $x['at']->format('D j') : ($x['allDay'] ? 'All day' : $x['at']->format('H:i'))) . '</time><a href="' . e($x['url']) . '">' . icon(KIND_ICON[$x['kind']]) . '<span>' . e($x['title']) . (($sub = trim(($dated && !$x['allDay'] ? $x['at']->format('H:i') . ' ' : '') . $x['note'])) !== '' ? '<small>' . e($sub) . '</small>' : '') . '</span></a></li>';
    }
    return $h ? "<ul class=\"day-line\">$h</ul>" : '';
}

function birthday_list(): string
{
    $t = new DateTimeImmutable('today'); $l = [];
    foreach (rows('SELECT id, name, birthday, relationship FROM {family} WHERE birthday IS NOT NULL') as $r) foreach (occurrences($r['birthday'], 'yearly', null, $t, $t->modify('+1 year')) as $o) { $l[] = [$o, $r]; break; }
    usort($l, fn($a, $b) => $a[0] <=> $b[0]);
    $h = '';
    foreach (array_slice($l, 0, 5) as [$o, $r]) {
        $in = (int) $t->diff($o)->days; $age = (int) $o->format('Y') - (int) substr($r['birthday'], 0, 4);
        $h .= '<li>' . avatar($r['name']) . '<a href="?p=family&amp;a=edit&amp;id=' . $r['id'] . '">' . e($r['name']) . '<small>' . e($r['relationship']) . ', turns ' . $age . '</small></a><b>' . ($in === 0 ? 'Today' : ($in === 1 ? 'Tomorrow' : ($in < 31 ? "In $in days" : $o->format('j M')))) . '</b></li>';
    }
    return $h ? "<ul class=\"people\">$h</ul>" : none('Add birthdays and they will count down here.', '?p=family&a=new', 'Add family');
}

function welcome(string $title, string $text, string $actions): string
{
    return '<section class="welcome"><div><h1>' . e($title) . '</h1><p>' . e($text) . '</p></div><div class="actions">' . $actions . '</div></section>';
}
function act(string $url, string $icon, string $label, string $area): string { return '<a class="btn act a-' . $area . '" href="' . e($url) . '">' . icon($icon) . e($label) . '</a>'; }
