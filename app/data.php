<?php
/** Total in the main currency for a table and date range. */
function total(string $table, string $dateCol, string $from, string $to, ?string $category = null): float
{
    $sql = "SELECT currency, SUM(amount) s FROM {{$table}} WHERE `$dateCol` BETWEEN ? AND ?" . ($category ? ' AND category=?' : '') . ' GROUP BY currency';
    $t = 0.0;
    foreach (rows($sql, $category ? [$from, $to, $category] : [$from, $to]) as $r) $t += in_base($r['s'], $r['currency']);
    return $t;
}

function period_range(string $period, ?string $day = null): array
{
    $d = new DateTimeImmutable($day ?? 'today');
    return match ($period) {
        'daily' => [$d->format('Y-m-d'), $d->format('Y-m-d')],
        'weekly' => [$d->modify('monday this week')->format('Y-m-d'), $d->modify('sunday this week')->format('Y-m-d')],
        default => [$d->format('Y-m-01'), $d->format('Y-m-t')],
    };
}

/** Each spending limit with what has been spent against it. */
function limit_status(?string $day = null): array
{
    $out = [];
    foreach (rows("SELECT * FROM {limits} ORDER BY FIELD(period,'daily','weekly','monthly'), category") as $l) {
        [$f, $t] = period_range($l['period'], $day);
        $spent = total('expenses', 'spent_on', $f, $t, $l['category'] ?: null);
        $label = ['daily' => 'today', 'weekly' => 'this week', 'monthly' => 'this month'][$l['period']];
        $out[] = $l + ['spent' => $spent, 'label' => ($l['category'] ?: 'All spending') . ' ' . $label, 'pct' => $l['amount'] > 0 ? $spent / $l['amount'] * 100 : 0];
    }
    return $out;
}

/** Balance and instalment status. Payments fill the plan from the earliest instalment. */
function debt_state(array $debt): array
{
    $total = $debt['principal'] + $debt['interest'];
    $paid = (float) val('SELECT COALESCE(SUM(amount),0) FROM {payments} WHERE debt_id=?', [$debt['id']]);
    $left = $paid;
    $plan = [];
    $next = null;
    $overdue = 0.0;
    $today = date('Y-m-d');
    foreach (rows('SELECT * FROM {installments} WHERE debt_id=? ORDER BY due_date, id', [$debt['id']]) as $i) {
        $cover = min($left, (float) $i['amount']);
        $left = round($left - $cover, 2);
        $i['remaining'] = round($i['amount'] - $cover, 2);
        $i['state'] = $i['remaining'] <= 0 ? 'paid' : ($i['due_date'] < $today ? 'overdue' : ($cover > 0 ? 'part paid' : 'upcoming'));
        if ($i['state'] === 'overdue') $overdue += $i['remaining'];
        if ($i['remaining'] > 0) $next ??= $i;
        $plan[] = $i;
    }
    $balance = round(max(0, $total - $paid), 2);
    if (!$plan && $balance > 0 && $debt['due_date']) {
        $next = ['due_date' => $debt['due_date'], 'remaining' => $balance, 'state' => $debt['due_date'] < $today ? 'overdue' : 'upcoming'];
        if ($next['state'] === 'overdue') $overdue = $balance;
    }
    return compact('total', 'paid', 'balance', 'plan', 'next', 'overdue');
}

/** What a payment notification says about a debt. */
function debt_vars(array $debt, array $s): array
{
    $n = $s['next']; $cur = $debt['currency'];
    return ['person' => $debt['person'], 'amount' => money($n ? $n['remaining'] : $s['balance'], $cur), 'balance' => money($s['balance'], $cur), 'due' => $n ? ($n['state'] === 'overdue' ? 'was due on ' : 'is due on ') . d($n['due_date']) : 'is still to be paid'];
}
/** Ready-to-send WhatsApp text for someone who owes money: the same words as the SMS. */
function debt_message(array $debt, array $s): string { return notice_words('debt_due', debt_vars($debt, $s) + ['name' => first_name($debt['person'])])[2]; }
/** Remind someone who owes me. Returns the messages made. */
function debt_notice(array $debt, array $s, string $by, string $origin): array
{
    $v = debt_vars($debt, $s);
    return notice('debt_due', $v, $origin, ['name' => $debt['person'], 'phone' => $debt['phone'], 'email' => $debt['email']], ['rows' => ['Amount' => $v['amount'], 'Date' => $s['next'] ? d($s['next']['due_date']) : '', 'Balance' => $v['balance']], 'button' => setting('phone1') !== '' ? ['Reply on WhatsApp', chat_link('Hello ' . setting('name') . ', this is about my payment.')] : null], $by);
}

function saving_total(int $id): float
{
    return (float) val("SELECT COALESCE(SUM(IF(kind='in',amount,-amount)),0) FROM {savings_entries} WHERE saving_id=?", [$id]);
}

function goal_progress(int $id): array
{
    $r = row('SELECT COUNT(*) n, COALESCE(SUM(done),0) d FROM {goal_steps} WHERE goal_id=?', [$id]);
    return [(int) $r['d'], (int) $r['n'], $r['n'] ? $r['d'] / $r['n'] * 100 : 0];
}

/** May the person using the office see this part? Everything, when it is the owner or the timed job. */
function sees(string $area): bool { $me = $GLOBALS['me'] ?? null; return !$me || $me['owner'] || in_array($area, explode(',', $me['areas']), true); }
/** The dates this person may see. */
function my_agenda(DateTimeImmutable $from, DateTimeImmutable $to): array
{
    return array_values(array_filter(agenda($from, $to), function ($x) { parse_str(ltrim($x['url'], '?'), $u); return sees(area($u['p'])); }));
}

/** Everything with a date, merged: schedule, reminders, tasks, payments due, birthdays, goals. */
function agenda(DateTimeImmutable $from, DateTimeImmutable $to): array
{
    $out = [];
    $add = function (DateTimeImmutable $at, bool $allDay, string $kind, string $title, string $url, string $note = '') use (&$out) {
        $out[] = compact('at', 'allDay', 'kind', 'title', 'url', 'note');
    };
    [$f, $t] = [$from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s')];
    [$fd, $ld] = [$from->format('Y-m-d'), $to->modify('-1 second')->format('Y-m-d')];

    foreach (rows("SELECT * FROM {events} WHERE start_at < ? AND (repeats<>'none' OR start_at >= ?)", [$t, $f]) as $r)
        foreach (occurrences($r['start_at'], $r['repeats'], $r['repeat_until'], $from, $to) as $o) $add($o, false, 'event', $r['title'], "?p=events&a=edit&id={$r['id']}", $r['location']);
    foreach (rows("SELECT * FROM {bookings} WHERE status='confirmed' AND start_at >= ? AND start_at < ?", [$f, $t]) as $r) $add(new DateTimeImmutable($r['start_at']), false, 'event', "Call with {$r['name']}", "?p=bookings&a=view&id={$r['id']}", $r['how']);
    foreach (rows("SELECT * FROM {reminders} WHERE done=0 AND due_at < ? AND (repeats<>'none' OR due_at >= ?)", [$t, $f]) as $r)
        foreach (occurrences($r['due_at'], $r['repeats'], null, $from, $to) as $o) $add($o, false, 'reminder', $r['audience'] === 'other' ? 'Message to ' . ($r['to_name'] ?: 'someone') . ": {$r['title']}" : $r['title'], "?p=reminders&a=edit&id={$r['id']}");
    foreach (rows('SELECT * FROM {tasks} WHERE done=0 AND task_date BETWEEN ? AND ?', [$fd, $ld]) as $r) $add(new DateTimeImmutable($r['task_date']), true, 'task', $r['title'], "?p=tasks&a=edit&id={$r['id']}");
    foreach (rows("SELECT * FROM {debts} WHERE status='open'") as $r) {
        $s = debt_state($r);
        $due = $s['plan'] ?: ($s['next'] ? [$s['next']] : []);
        foreach ($due as $i) if ($i['remaining'] > 0 && $i['due_date'] >= $fd && $i['due_date'] <= $ld) {
            $txt = $r['direction'] === 'owe' ? "Pay {$r['person']} " : "{$r['person']} owes me ";
            $add(new DateTimeImmutable($i['due_date']), true, 'money', $txt . money($i['remaining'], $r['currency']), "?p=debts_{$r['direction']}&a=view&id={$r['id']}");
        }
    }
    foreach (rows('SELECT id, name, birthday FROM {family} WHERE birthday IS NOT NULL') as $r)
        foreach (occurrences($r['birthday'], 'yearly', null, $from, $to) as $o) {
            $age = (int) $o->format('Y') - (int) substr($r['birthday'], 0, 4);
            $add($o, true, 'birthday', $r['name'] . ($age > 0 ? " turns $age" : ' is born'), "?p=family&a=edit&id={$r['id']}");
        }
    foreach (rows("SELECT id, title, target_date d FROM {goals} WHERE status='active' AND target_date BETWEEN ? AND ?", [$fd, $ld]) as $r) $add(new DateTimeImmutable($r['d']), true, 'goal', "Goal: {$r['title']}", "?p=goals&a=view&id={$r['id']}");
    foreach (rows("SELECT s.goal_id id, s.title, s.due_date d FROM {goal_steps} s WHERE s.done=0 AND s.due_date BETWEEN ? AND ?", [$fd, $ld]) as $r) $add(new DateTimeImmutable($r['d']), true, 'goal', $r['title'], "?p=goals&a=view&id={$r['id']}");
    foreach (rows("SELECT id, name, target_date d FROM {savings} WHERE status='active' AND target_date BETWEEN ? AND ?", [$fd, $ld]) as $r) $add(new DateTimeImmutable($r['d']), true, 'goal', "Savings target: {$r['name']}", "?p=savings&a=view&id={$r['id']}");

    usort($out, fn($a, $b) => [$a['at']->format('Y-m-d'), !$a['allDay'], $a['at']] <=> [$b['at']->format('Y-m-d'), !$b['allDay'], $b['at']]);
    return $out;
}

/** Tick or untick. Repeating reminders move on; repeating tasks leave a copy for the next date. */
function toggle(array $m, int $id): string
{
    $r = row("SELECT * FROM {{$m['table']}} WHERE id=?", [$id]);
    if (!$r) return '';
    if ($m['key'] === 'reminders' && !$r['done'] && $r['repeats'] !== 'none') {
        $next = next_after($r['due_at'], $r['repeats'], new DateTimeImmutable());
        update('reminders', $id, ['due_at' => $next->format('Y-m-d H:i:s'), 'notified_at' => null]);
        return 'Done. Next reminder: ' . $next->format('j M Y, H:i') . '.';
    }
    $done = $r['done'] ? 0 : 1;
    update($m['table'], $id, ['done' => $done] + ($m['key'] === 'tasks' ? ['done_at' => $done ? date('Y-m-d H:i:s') : null] : []));
    if ($m['key'] === 'tasks' && $done && $r['repeats'] !== 'none') {
        $next = next_after($r['task_date'] ?? 'today', $r['repeats'], new DateTimeImmutable('today'))->format('Y-m-d');
        if (!val('SELECT id FROM {tasks} WHERE title=? AND task_date=? AND repeats=?', [$r['title'], $next, $r['repeats']])) {
            insert('tasks', ['task_date' => $next] + array_intersect_key($r, array_flip(['title', 'priority', 'area', 'repeats', 'notes'])));
        }
        return 'Done. Added again for ' . d($next) . '.';
    }
    return '';
}

function letter_templates(): array
{
    $me = setting('name');
    $co = setting('company');
    return [
        'proposal' => ['Business proposal', ['subject' => 'Proposal for website design and development', 'body' => "Thank you for the opportunity to present this proposal on behalf of $co.\n\nBased on our discussion, I propose the following:\n\n- Scope: [what will be delivered]\n- Timeline: [start and finish dates]\n- Cost: [amount and payment terms]\n\nI have over 7 years of experience in web development, software and graphic design, and I will be your direct contact throughout.\n\nI would be glad to discuss any part of this proposal."]],
        'payment' => ['Payment request', ['subject' => 'Request for payment of outstanding balance', 'body' => "I am writing about the outstanding balance of [amount] for [service or agreement], which was due on [date].\n\nKindly arrange payment by [new date]. If you would prefer to pay in instalments, please let me know and we can agree on a plan.\n\nIf you have already paid, please ignore this letter and accept my thanks."]],
        'application' => ['Application', ['subject' => 'Application for [position or service]', 'body' => "I wish to apply for [position or service] as advertised on [where].\n\nI am a web developer and graphic designer with over 7 years of experience, and I lead $co. My work covers websites, custom software and brand design.\n\nI would welcome the chance to discuss how I can contribute."]],
        'recommendation' => ['Recommendation', ['subject' => 'Recommendation for [name]', 'salutation' => 'To whom it may concern,', 'body' => "I am pleased to recommend [name], whom I have known for [period] as [relationship].\n\nDuring this time, [he/she/they] showed [qualities and examples].\n\nPlease contact me if you need any further information."]],
        'thanks' => ['Thank-you letter', ['subject' => 'Thank you', 'body' => "Thank you for choosing $co for [project]. It was a pleasure working with you and your team.\n\nIf you need any changes or support, please reach me directly.\n\nI look forward to working with you again.", 'closing' => 'Kind regards,']],
    ];
}

// ---------- Dashboards ----------

/** Income and spending for each of the last $n months, in the main currency. */
function cash_months(int $n): array
{
    $first = (new DateTimeImmutable('first day of this month'))->setTime(0, 0)->modify('-' . ($n - 1) . ' month');
    $out = [];
    for ($i = 0; $i < $n; $i++) $out[$first->modify("+$i month")->format('Y-m')] = ['in' => 0.0, 'out' => 0.0];
    foreach ([['incomes', 'received_on', 'in'], ['expenses', 'spent_on', 'out']] as [$t, $c, $k])
        foreach (rows("SELECT DATE_FORMAT(`$c`,'%Y-%m') m, currency, SUM(amount) s FROM {{$t}} WHERE `$c` BETWEEN ? AND ? GROUP BY m, currency", [$first->format('Y-m-d'), date('Y-m-t')]) as $r)
            if (isset($out[$r['m']])) $out[$r['m']][$k] += in_base($r['s'], $r['currency']);
    return $out;
}

/** Spending per day for the last $n days. */
function daily_spend(int $n): array
{
    $t = new DateTimeImmutable('today');
    $days = [];
    for ($i = $n - 1; $i >= 0; $i--) $days[$t->modify("-$i day")->format('Y-m-d')] = 0.0;
    foreach (rows('SELECT spent_on, currency, SUM(amount) s FROM {expenses} WHERE spent_on BETWEEN ? AND ? GROUP BY spent_on, currency', [array_key_first($days), $t->format('Y-m-d')]) as $r) $days[$r['spent_on']] += in_base($r['s'], $r['currency']);
    return $days;
}

/** Each category keeps one colour everywhere. Those without their own are grouped as Other. */
const CAT_SLOT = ['Transport' => 1, 'Food' => 2, 'Bills and airtime' => 3, 'Internet and hosting' => 4, 'Family' => 5, 'Business' => 6, 'Rent' => 7, 'Health' => 8];

function spend_split(string $from, string $to): array
{
    $by = [];
    foreach (rows('SELECT category c, currency, SUM(amount) s FROM {expenses} WHERE spent_on BETWEEN ? AND ? GROUP BY category, currency', [$from, $to]) as $r) $by[$r['c']] = ($by[$r['c']] ?? 0) + in_base($r['s'], $r['currency']);
    arsort($by);
    $out = []; $other = 0.0;
    foreach ($by as $c => $v) if (isset(CAT_SLOT[$c]) && count($out) < 5) $out[] = [$c, $v, CAT_SLOT[$c]]; else $other += $v;
    if ($other > 0) $out[] = ['Other', $other, 0];
    return $out;
}

/** What you own, less what you owe. */
function net_position(): array
{
    $n = ['assets' => 0.0, 'savings' => 0.0, 'owed' => 0.0, 'owe' => 0.0];
    foreach (rows('SELECT value, currency FROM {assets}') as $r) $n['assets'] += in_base($r['value'], $r['currency']);
    foreach (rows('SELECT id, currency FROM {savings}') as $r) $n['savings'] += in_base(saving_total((int) $r['id']), $r['currency']);
    foreach (open_debts() as [$r, $s]) $n[$r['direction']] += in_base($s['balance'], $r['currency']);
    return $n + ['net' => $n['assets'] + $n['savings'] + $n['owed'] - $n['owe']];
}

/** @return array{0:array,1:array}[] open debts with their state, soonest payment first */
function open_debts(): array
{
    static $d = null;
    if ($d === null) {
        $d = array_map(fn($r) => [$r, debt_state($r)], rows("SELECT * FROM {debts} WHERE status='open'"));
        usort($d, fn($a, $b) => ($a[1]['next']['due_date'] ?? '9999') <=> ($b[1]['next']['due_date'] ?? '9999'));
    }
    return $d;
}

/** Things that need attention, for the bell. */
function alerts(): array
{
    $out = [];
    foreach (rows("SELECT id, title, due_at FROM {reminders} WHERE done=0 AND audience='me' AND due_at<? ORDER BY due_at LIMIT 8", [date('Y-m-d H:i:s')]) as $r) $out[] = ['bell', 'plan', $r['title'], 'Reminder, ' . d($r['due_at'], 'j M H:i'), "?p=reminders&a=edit&id={$r['id']}"];
    foreach (open_debts() as [$r, $s]) if ($s['overdue'] > 0) $out[] = ['hand-coins', 'money', $r['direction'] === 'owe' ? "Pay {$r['person']}" : "{$r['person']} owes you", money($s['overdue'], $r['currency']) . ' overdue', "?p=debts_{$r['direction']}&a=view&id={$r['id']}"];
    foreach (limit_status() as $l) if ($l['pct'] > 100) $out[] = ['gauge', 'money', 'Over your limit', $l['label'] . ': ' . money($l['spent']) . ' of ' . money($l['amount']), '?p=expenses'];
    if ($n = (int) val("SELECT COUNT(*) FROM {outbox} WHERE status='failed' AND created_at>?", [date('Y-m-d H:i:s', time() - 172800)])) $out[] = ['send', 'tell', $n === 1 ? '1 message was not sent' : "$n messages were not sent", 'SMS and email', '?p=outbox'];
    if ($n = (int) val('SELECT COUNT(*) FROM {messages} WHERE is_read=0')) $out[] = ['inbox', 'site', $n === 1 ? '1 new message' : "$n new messages", 'From your website', '?p=messages'];
    foreach (['quotes' => ['quote request', 'receipt'], 'proposals' => ['project proposal', 'handshake']] as $t => [$l, $i]) if ($n = (int) val("SELECT COUNT(*) FROM {{$t}} WHERE status='new'")) $out[] = [$i, 'shop', $n === 1 ? "1 new $l" : "$n new {$l}s", 'From your website', "?p=$t"];
    if ($n = (int) val("SELECT COUNT(*) FROM {gifts} WHERE status='sent'")) $out[] = ['cup-soda', 'shop', $n === 1 ? '1 soda to check in your bank' : "$n sodas to check in your bank", 'Sent by bank transfer', '?p=gifts&f_status=sent'];
    return array_values(array_filter($out, fn($x) => sees($x[1])));
}

/** Search every section. */
function search_all(string $s): array
{
    $like = '%' . addcslashes($s, '%_\\') . '%';
    $out = [];
    foreach (array_keys(modules()) as $k) {
        $m = module($k);
        if (!$m['search'] || isset($m['parent']) || !sees(area($k))) continue;
        $w = '(' . implode(' OR ', array_map(fn($c) => "`$c` LIKE ?", $m['search'])) . ')';
        $a = array_fill(0, count($m['search']), $like);
        foreach ($m['scope'] as $c => $v) { $w .= " AND `$c`=?"; $a[] = $v; }
        foreach (rows("SELECT * FROM {{$m['table']}} WHERE $w ORDER BY id DESC LIMIT 4", $a) as $r)
            $out[] = ['title' => (string) ($r[$m['search'][0]] ?: $m['one']), 'note' => $m['title'], 'icon' => $m['icon'], 'area' => area($k), 'url' => "?p=$k&a=" . ($m['children'] || isset($m['detail']) ? 'view' : 'edit') . "&id={$r['id']}"];
        if (count($out) >= 20) break;
    }
    return $out;
}

/** Colour area a page belongs to: plan, money, life or site. */
function area(string $p): string
{
    $fixed = ['dashboard' => 'plan', 'calendar' => 'plan', 'outbox' => 'tell', 'notices' => 'tell', 'money' => 'money', 'life' => 'life', 'website' => 'site', 'site' => 'site', 'seo' => 'site', 'messages' => 'site', 'visitors' => 'site', 'languages' => 'site', 'reports' => 'money', 'staff' => 'plan'];
    if (isset($fixed[$p])) return $fixed[$p];
    $m = modules()[$p] ?? null;
    if (isset($m['parent'])) return in_array($m['parent'], ['debts', 'savings'], true) ? 'money' : 'life';
    return ['Plan' => 'plan', 'Money' => 'money', 'Life' => 'life', 'Website' => 'site', 'Marketplace' => 'shop', 'Notifications' => 'tell'][$m['group'] ?? ''] ?? 'plan';
}
