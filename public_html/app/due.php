<?php
/** Finds everything that should be sent by now. Run by cron, and by the open office if cron is not set up. */
function run_reminders(): int
{
    $lock = 'send_' . config('db_name');
    if (!(int) val('SELECT GET_LOCK(?,0)', [$lock])) return 0; // another run is busy
    try { queue_due(new DateTimeImmutable()); $n = send_waiting(); }
    finally { val('SELECT RELEASE_LOCK(?)', [$lock]); }
    return $n;
}

function queue_due(DateTimeImmutable $now): void
{
    $ts = $now->format('Y-m-d H:i:s');
    foreach (rows('SELECT * FROM {reminders} WHERE done=0 AND due_at<=?', [$ts]) as $r) {
        $at = latest_at($r['due_at'], $r['repeats'], $now);
        if (!$at || ($r['notified_at'] && new DateTimeImmutable($r['notified_at']) >= $at)) continue;
        $stale = $at < $now->modify('-1 day');
        $key = "rem:{$r['id']}:" . $at->format('YmdHi');
        if ($r['audience'] === 'other') {
            $who = ['name' => $r['to_name'], 'phone' => $r['to_phone'], 'email' => $r['to_email']];
            notice('reminder_other', ['title' => rtrim($r['title'], '. ')], $key, $who, ['text' => for_person(trim($r['message']), $r['to_name'])], $r['send_by'], $stale ? 'Not sent: it was more than a day late.' : '');
            update('reminders', (int) $r['id'], ['notified_at' => $ts] + ($r['repeats'] === 'none' ? ['done' => 1] : []));
        } elseif (!$stale) {
            notice('reminder', ['title' => rtrim($r['title'], '. '), 'date' => $at->format('j M H:i')], $key, null, ['rows' => ['When' => $at->format('l j F Y, H:i')], 'quote' => $r['notes'], 'button' => ['Open my reminders', office_link('?p=reminders')]], $r['send_by']);
            update('reminders', (int) $r['id'], ['notified_at' => $ts]);
        }
    }
    foreach (rows("SELECT * FROM {events} WHERE remind<>'0' AND remind<>''") as $r) {
        $lead = (int) $r['remind'];
        foreach (occurrences($r['start_at'], $r['repeats'], $r['repeat_until'], $now, $now->modify("+$lead minutes +1 second")) as $at) {
            if ($r['notified_at'] && new DateTimeImmutable($r['notified_at']) >= $at->modify("-$lead minutes")) continue;
            notice('event', ['title' => rtrim($r['title'], '. '), 'time' => $at->format('H:i, j M'), 'date' => $at->format('D j M H:i'), 'place' => $r['location']], "ev:{$r['id']}:" . $at->format('YmdHi') . ":$lead", null, ['rows' => ['When' => $at->format('l j F Y, H:i'), 'Place' => $r['location']], 'quote' => $r['notes'], 'button' => ['Open my calendar', office_link('?p=calendar')]], $r['remind_by']);
            update('events', (int) $r['id'], ['notified_at' => $ts]);
            break;
        }
    }
    foreach (rows("SELECT * FROM {bookings} WHERE status='confirmed' AND start_at>? AND start_at<=?", [$ts, $now->modify('+3 hour')->format('Y-m-d H:i:s')]) as $r) {
        $at = strtotime($r['start_at']); $k = "{$r['id']}:" . date('YmdHi', $at);
        if ($at - $now->getTimestamp() <= 1800) book_tell_me($r, 'booking_soon', "booksoon:$k");
        if (strtotime($r['created_at']) < $at - 21600) book_tell($r, 'booking_remind', "auto:bookrem:$k", ['open' => 1]); // not when they booked a moment ago
    }
    $hour = (int) $now->format('G');
    if ($hour >= 9 && $hour < 19) foreach (rows("SELECT * FROM {debts} WHERE status='open'") as $r) {
        $mine = $r['direction'] === 'owe';
        if (!$mine && $r['auto_remind'] === 'none') continue;
        $s = debt_state($r);
        if (!$s['next'] || $s['balance'] <= 0) continue;
        $days = (int) $now->setTime(0, 0)->diff(new DateTimeImmutable($s['next']['due_date']))->format('%r%a');
        $stage = $days > 3 ? '' : ($days > 0 ? 'before' : ($days === 0 ? 'day' : ($days > -7 ? '' : 'late' . intdiv(-$days, 7))));
        if ($stage === '') continue;
        $key = "debt:{$r['id']}:{$s['next']['due_date']}:$stage";
        if (!$mine) debt_notice($r, $s, $r['auto_remind'], $key);
        else notice('pay_due', $v = debt_vars($r, $s), $key, null, ['rows' => ['Amount' => $v['amount'], 'Balance' => $v['balance']], 'button' => ['Open this debt', office_link("?p=debts_owe&a=view&id={$r['id']}")]]);
    }
    foreach (limit_status() as $l) if ($l['pct'] > 100) notice('limit', ['limit' => $l['label'], 'spent' => money($l['spent']), 'amount' => money($l['amount'])], "limit:{$l['id']}:" . period_range($l['period'])[0], null, ['rows' => ['Spent' => money($l['spent']), 'Limit' => money($l['amount'])], 'button' => ['See my spending', office_link('?p=expenses')]]);
    if ($hour >= 9 && notice_by('birthday') !== 'none') foreach (rows('SELECT id, name, birthday FROM {family} WHERE birthday IS NOT NULL') as $r) {
        $t = $now->setTime(0, 0)->modify('+1 day');
        foreach (occurrences($r['birthday'], 'yearly', null, $t, $t->modify('+1 day')) as $o) notice('birthday', ['person' => $r['name'], 'date' => $o->format('j F')], "bday:{$r['id']}:" . $o->format('Y'), null, ['rows' => ['Turns' => (int) $o->format('Y') - (int) substr($r['birthday'], 0, 4)], 'button' => ['Open family', office_link('?p=family')]]);
    }
    if ($now->format('j') === '1' && $hour >= (int) setting('digest_hour') && notice_by('report') !== 'none') {
        $m = $now->modify('-1 month')->format('Y-m'); $x = money_report($m); $left = signed($x['in'] - $x['out']);
        if ($x['in'] + $x['out'] > 0) notice('report', ['month' => $x['name'], 'in' => money($x['in']), 'out' => money($x['out']), 'left' => $left], "report:$m", null, ['rows' => ['Income' => money($x['in']), 'Spending' => money($x['out']), 'Left over' => $left, 'Most spent on' => (string) array_key_first($x['category'])], 'button' => ['Open the report', office_link("?p=reports&m=$m")]]);
    }
    $today = $now->format('Y-m-d');
    if (notice_by('digest') !== 'none' && $hour >= (int) setting('digest_hour') && setting('digest_last') !== $today) {
        [$body, $sms] = digest($now->setTime(0, 0));
        if ($body !== '') notice('digest', ['date' => $now->format('l j F'), 'list' => $body, 'short' => $sms], "day:$today", null, ['button' => ['Open my office', office_link('')]]);
        set_setting('digest_last', $today);
    }
}

/** @return array{0:string,1:string} morning summary as an email and as a short SMS */
function digest(DateTimeImmutable $d0): array
{
    $today = $d0->format('Y-m-d'); $body = '';
    $sec = function (string $h, array $ls) use (&$body) { if ($ls) $body .= "## $h\n" . implode("\n", array_map(fn($l) => "- $l", $ls)) . "\n\n"; };
    $items = array_map(fn($x) => ($x['allDay'] ? '' : $x['at']->format('H:i') . ' ') . $x['title'], agenda($d0, $d0->modify('+1 day')));
    $sec('Today', $items);
    $old = array_column(rows('SELECT title FROM {tasks} WHERE done=0 AND task_date<?', [$today]), 'title');
    $sec('Tasks from earlier days', $old);
    $late = ['owe' => [], 'owed' => []];
    foreach (rows("SELECT * FROM {debts} WHERE status='open'") as $r) if (($s = debt_state($r))['overdue'] > 0) $late[$r['direction']][] = $r['person'] . ': ' . money($s['overdue'], $r['currency']);
    $sec('Overdue payments you owe', $late['owe']);
    $sec('Overdue payments owed to you', $late['owed']);
    $sec('Coming up this week', array_map(fn($x) => $x['at']->format('D j M') . ' ' . $x['title'], array_filter(agenda($d0->modify('+1 day'), $d0->modify('+8 day')), fn($x) => $x['kind'] !== 'task')));
    $sms = 'Today: ' . ($items ? implode('; ', array_slice($items, 0, 5)) . (count($items) > 5 ? '; and ' . (count($items) - 5) . ' more' : '') : 'nothing planned') . '.';
    if ($old) $sms .= ' ' . count($old) . ' older task' . (count($old) > 1 ? 's' : '') . ' waiting.';
    if ($n = count($late['owe']) + count($late['owed'])) $sms .= " $n overdue payment" . ($n > 1 ? 's' : '') . '.';
    return [$body, mb_strimwidth($sms, 0, 306, '...')];
}

/** Once a day, look at the SMS units left and warn me while there is still time. */
function watch_units(): void
{
    $today = date('Y-m-d');
    if (!sms_ready() || (int) date('G') < 8 || setting('units_last') === $today || notice_by('sms_low') === 'none') return;
    set_setting('units_last', $today);
    $j = sms_api('balance.php'); $n = (float) ($j['sms_units'] ?? 0);
    if ($j['success'] && $n < 50) notice('sms_low', ['units' => number_format($n)], 'smslow:' . date('oW'), null, [], $n < 1 ? 'email' : null);
}
