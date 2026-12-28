<?php
/** Calls that visitors book by themselves, in the hours I choose. */
const BOOK_DAYS = [1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

function book_set(): array
{
    $len = max(10, min(240, (int) setting('book_len', '30')));
    return ['on' => setting('book_on') === '1', 'days' => array_filter(array_map('intval', explode(',', setting('book_days', '1,2,3,4,5')))), 'from' => setting('book_from', '09:00'), 'to' => setting('book_to', '17:00'),
        'len' => $len, 'gap' => max(0, min(120, (int) setting('book_gap', '0'))), 'notice' => max(0, min(336, (int) setting('book_notice', '12'))), 'ahead' => max(1, min(120, (int) setting('book_ahead', '30'))), 'how' => lines(setting('book_how', "WhatsApp call\nPhone call")) ?: ['Phone call']];
}

/** Times already taken, by booked calls and by my own schedule. @return array<int,array{0:int,1:int}> */
function book_taken(DateTimeImmutable $from, DateTimeImmutable $to): array
{
    $out = []; $a = $from->modify('-2 day'); $f = 'Y-m-d H:i:s';
    foreach (rows("SELECT start_at, minutes FROM {bookings} WHERE status='confirmed' AND start_at>=? AND start_at<?", [$a->format($f), $to->format($f)]) as $r) { $t = strtotime($r['start_at']); $out[] = [$t, $t + 60 * max(10, (int) $r['minutes'])]; }
    foreach (rows("SELECT * FROM {events} WHERE start_at < ? AND (repeats<>'none' OR start_at >= ? OR end_at > ?)", [$to->format($f), $a->format($f), $from->format($f)]) as $r) {
        $len = $r['end_at'] ? max(900, strtotime($r['end_at']) - strtotime($r['start_at'])) : 3600;
        if ($r['repeats'] === 'none') { $t = strtotime($r['start_at']); $out[] = [$t, $t + $len]; continue; }
        foreach (occurrences($r['start_at'], $r['repeats'], $r['repeat_until'], $a, $to) as $o) $out[] = [$o->getTimestamp(), $o->getTimestamp() + $len];
    }
    return $out;
}

/** Free times on one day. @return DateTimeImmutable[] */
function book_free(string $day): array
{
    $b = book_set(); $d = DateTimeImmutable::createFromFormat('!Y-m-d', $day);
    if (!$b['on'] || !$d || $d->format('Y-m-d') !== $day || !in_array((int) $d->format('N'), $b['days'], true) || $day > date('Y-m-d', strtotime("+{$b['ahead']} day"))) return [];
    [$from, $to] = [new DateTimeImmutable("$day {$b['from']}"), new DateTimeImmutable("$day {$b['to']}")];
    $soon = time() + $b['notice'] * 3600; $taken = book_taken($from, $to); $out = [];
    for ($t = $from->getTimestamp(); $t + $b['len'] * 60 <= $to->getTimestamp(); $t += ($b['len'] + $b['gap']) * 60) {
        if ($t < $soon) continue;
        foreach ($taken as [$x, $y]) if ($t < $y + $b['gap'] * 60 && $t + $b['len'] * 60 > $x - $b['gap'] * 60) continue 2;
        $out[] = (new DateTimeImmutable('@' . $t))->setTimezone(new DateTimeZone(date_default_timezone_get()));
    }
    return $out;
}

/** The next days with a free time. @return array<string,int> day => how many times */
function book_days(int $max = 14): array
{
    $b = book_set(); $out = [];
    for ($i = 0; $i <= $b['ahead'] && count($out) < $max; $i++) if ($n = count(book_free($d = date('Y-m-d', strtotime("+$i day"))))) $out[$d] = $n;
    return $out;
}

/** What the messages about a call say. */
function book_vars(array $r): array
{
    $t = strtotime($r['start_at']);
    return ['when' => date('l j F Y, H:i', $t), 'short' => date('D j M, H:i', $t), 'how' => $r['how'], 'link' => base_url() . '/' . page_link('book', $r['token']), 'topic' => mb_strimwidth(preg_replace('/\s+/', ' ', $r['topic']), 0, 120, '...'), 'person' => $r['name'], 'contact' => $r['phone'] ?: $r['email'], 'zone' => book_zone()];
}
function book_on(): bool { return setting('book_on') === '1'; }
function book_zone(): string { return str_replace('_', ' ', substr(strrchr('/' . date_default_timezone_get(), '/'), 1)) . ' time'; }
function book_rows(array $r): array { $v = book_vars($r); return ['When' => $v['when'] . ', ' . $v['zone'], 'How' => $v['how'], 'Lasts' => (int) $r['minutes'] . ' minutes']; }
/** Tell the visitor about their call. */
function book_tell(array $r, string $key, string $origin, array $x = [], ?string $by = null): array
{
    $v = array_diff_key(book_vars($r), ['topic' => 1, 'person' => 1, 'contact' => 1]) + ['phone' => setting('phone1')];
    return notice($key, $v, $origin, ['name' => $r['name'], 'phone' => $r['phone'], 'email' => $r['email']], $x + ['rows' => book_rows($r), 'button' => $key === 'booking_off' ? ['Choose another time', base_url() . '/' . page_link('book')] : ['See or cancel this call', $v['link']]], $by);
}
/** Tell me. */
function book_tell_me(array $r, string $key, string $origin): array
{
    return notice($key, book_vars($r), $origin, null, ['rows' => book_rows($r) + ['Phone' => $r['phone'], 'Email' => $r['email']], 'quote' => $r['topic'], 'reply' => $r['email'], 'button' => ['Open this call', office_link("?p=bookings&a=view&id={$r['id']}")]]);
}

/** A calendar file, so the call lands in their own calendar. */
function book_ics(array $r): string
{
    $x = fn(string $s) => str_replace(["\\", ';', ',', "\r", "\n"], ['\\\\', '\;', '\,', '', '\n'], $s); $z = fn(int $t) => gmdate('Ymd\THis\Z', $t); $t = strtotime($r['start_at']);
    return implode("\r\n", ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Portfolio//Booking//EN', 'BEGIN:VEVENT', 'UID:' . $r['token'] . '@booking', 'DTSTAMP:' . $z(time()), 'DTSTART:' . $z($t), 'DTEND:' . $z($t + 60 * (int) $r['minutes']), 'SUMMARY:' . $x('Call with ' . setting('name')), 'DESCRIPTION:' . $x($r['how'] . '. ' . book_vars($r)['link']), 'END:VEVENT', 'END:VCALENDAR', '']);
}
