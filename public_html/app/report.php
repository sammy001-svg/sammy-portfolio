<?php
/** Money reports for a month or a year. All totals are in the main currency. */
function report_months(string $from, string $to): array
{
    $out = [];
    for ($d = new DateTimeImmutable(substr($from, 0, 7) . '-01'); $d->format('Y-m-d') <= $to; $d = $d->modify('+1 month')) $out[$d->format('Y-m')] = ['in' => 0.0, 'out' => 0.0];
    foreach ([['incomes', 'received_on', 'in'], ['expenses', 'spent_on', 'out']] as [$t, $c, $k])
        foreach (rows("SELECT DATE_FORMAT(`$c`,'%Y-%m') m, currency, SUM(amount) s FROM {{$t}} WHERE `$c` BETWEEN ? AND ? GROUP BY m, currency", [$from, $to]) as $r) $out[$r['m']][$k] += in_base($r['s'], $r['currency']);
    return $out;
}
function report_split(string $table, string $date, string $col, string $from, string $to): array
{
    $by = [];
    foreach (rows("SELECT `$col` c, currency, SUM(amount) s, COUNT(*) n FROM {{$table}} WHERE `$date` BETWEEN ? AND ? GROUP BY `$col`, currency", [$from, $to]) as $r) { $k = $r['c'] ?: 'Other'; $by[$k] = [($by[$k][0] ?? 0) + in_base($r['s'], $r['currency']), ($by[$k][1] ?? 0) + $r['n']]; }
    uasort($by, fn($a, $b) => $b[0] <=> $a[0]);
    return $by;
}
/** @param string $p a month (2026-12) or a year (2026) */
function money_report(string $p): array
{
    $year = strlen($p) === 4; $from = $year ? "$p-01-01" : "$p-01"; $to = $year ? "$p-12-31" : date('Y-m-t', strtotime($from));
    $pf = date('Y-m-d', strtotime($from . ($year ? ' -1 year' : ' -1 month'))); $pt = date('Y-m-d', strtotime("$from -1 day"));
    $paid = fn(string $dir) => array_sum(array_map(fn($r) => in_base($r['s'], $r['currency']), rows('SELECT d.currency, SUM(p.amount) s FROM {payments} p JOIN {debts} d ON d.id=p.debt_id WHERE d.direction=? AND p.paid_on BETWEEN ? AND ? GROUP BY d.currency', [$dir, $from, $to])));
    return ['year' => $year, 'from' => $from, 'to' => $to, 'name' => $year ? $p : date('F Y', strtotime($from)), 'before' => $year ? (string) ($p - 1) : date('F Y', strtotime($pf)),
        'in' => total('incomes', 'received_on', $from, $to), 'out' => total('expenses', 'spent_on', $from, $to), 'pin' => total('incomes', 'received_on', $pf, $pt), 'pout' => total('expenses', 'spent_on', $pf, $pt),
        'source' => report_split('incomes', 'received_on', 'source', $from, $to), 'category' => report_split('expenses', 'spent_on', 'category', $from, $to), 'wasout' => report_split('expenses', 'spent_on', 'category', $pf, $pt),
        'months' => $year ? report_months($from, $to) : [], 'got' => $paid('owed'), 'gave' => $paid('owe'),
        'saved' => array_sum(array_map(fn($r) => in_base($r['s'], $r['currency']), rows("SELECT s.currency, SUM(IF(e.kind='out',-e.amount,e.amount)) s FROM {savings_entries} e JOIN {savings} s ON s.id=e.saving_id WHERE e.entry_date BETWEEN ? AND ? GROUP BY s.currency", [$from, $to])))];
}
/** "12% more than November 2026" */
function report_change(float $now, float $was, string $before): string
{
    if ($was <= 0) return "Nothing in $before";
    $p = (int) round(($now - $was) / $was * 100);
    return $p === 0 ? "Same as $before" : abs($p) . '% ' . ($p > 0 ? 'more' : 'less') . " than $before";
}
/** The report as a spreadsheet. */
function report_csv(string $p): void
{
    if (!preg_match('/^20\d\d(-(0[1-9]|1[0-2]))?$/', $p)) $p = date('Y-m');
    $r = money_report($p); $c = base_cur();
    header('Content-Type: text/csv; charset=utf-8'); header("Content-Disposition: attachment; filename=\"report-$p.csv\"");
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    $put = fn(array $x) => fputcsv($o, array_map(fn($v) => is_float($v) ? number_format($v, 2, '.', '') : $v, $x), ',', '"', '');
    $put(['Money report', $r['name'], "All amounts in $c"]); $put([]);
    foreach (['Income' => 'in', 'Spending' => 'out'] as $l => $k) $put([$l, (float) $r[$k]]);
    $put(['Left over', (float) ($r['in'] - $r['out'])]); $put(['Received from people who owe me', (float) $r['got']]); $put(['Paid on my debts', (float) $r['gave']]); $put(['Put into savings', (float) $r['saved']]);
    if ($r['months']) { $put([]); $put(['Month', 'Income', 'Spending', 'Left over']); foreach ($r['months'] as $k => $x) $put([date('F Y', strtotime("$k-01")), (float) $x['in'], (float) $x['out'], (float) ($x['in'] - $x['out'])]); }
    foreach (['source' => 'Where money came from', 'category' => 'Where money went'] as $k => $l) { $put([]); $put([$l, 'Amount', 'Entries']); foreach ($r[$k] as $n => [$v, $e]) $put([$n, (float) $v, $e]); }
}
function signed(float $n): string { return ($n < 0 ? '−' : '') . money(abs($n)); }
