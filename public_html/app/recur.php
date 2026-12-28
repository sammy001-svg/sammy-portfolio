<?php
const REPEATS = ['none' => 'Does not repeat', 'daily' => 'Every day', 'weekly' => 'Every week', 'monthly' => 'Every month', 'yearly' => 'Every year'];

/** The n-th repeat of a date. 31 Jan + 1 month is 28/29 Feb, not 3 March. */
function nth(DateTimeImmutable $base, string $rule, int $n): DateTimeImmutable
{
    if ($n === 0 || $rule === 'none') return $base;
    if ($rule === 'daily') return $base->modify("+$n day");
    if ($rule === 'weekly') return $base->modify('+' . ($n * 7) . ' day');
    $m = (int) $base->format('Y') * 12 + (int) $base->format('n') - 1 + $n * ($rule === 'yearly' ? 12 : 1);
    [$y, $mo] = [intdiv($m, 12), $m % 12 + 1];
    $last = (int) (new DateTimeImmutable(sprintf('%04d-%02d-01', $y, $mo)))->format('t');
    return $base->setDate($y, $mo, min((int) $base->format('j'), $last));
}

/** Number of repeats that certainly start before $at, to skip ahead quickly. */
function skip_n(DateTimeImmutable $base, string $rule, DateTimeImmutable $at): int
{
    if ($rule === 'none' || $at <= $base) return 0;
    $days = $base->diff($at)->days;
    $months = ((int) $at->format('Y') - (int) $base->format('Y')) * 12 + (int) $at->format('n') - (int) $base->format('n');
    return max(0, match ($rule) { 'daily' => $days, 'weekly' => intdiv($days, 7), 'monthly' => $months, 'yearly' => intdiv($months, 12), default => 0 } - 1);
}

/** @return DateTimeImmutable[] every occurrence with $from <= t < $to */
function occurrences(string $base, string $rule, ?string $until, DateTimeImmutable $from, DateTimeImmutable $to): array
{
    $b = new DateTimeImmutable($base);
    $end = $until ? min($to, (new DateTimeImmutable($until))->setTime(0, 0)->modify('+1 day')) : $to;
    $out = [];
    for ($n = skip_n($b, $rule, $from);; $n++) {
        $t = nth($b, $rule, $n);
        if ($t >= $end) break;
        if ($t >= $from) $out[] = $t;
        if ($rule === 'none') break;
    }
    return $out;
}

/** First occurrence strictly after $after. */
function next_after(string $base, string $rule, DateTimeImmutable $after): DateTimeImmutable
{
    $b = new DateTimeImmutable($base);
    for ($n = max(1, skip_n($b, $rule, $after));; $n++) {
        $t = nth($b, $rule, $n);
        if ($t > $after) return $t;
    }
}

/** Latest occurrence at or before $now, or null if it has not started. */
function latest_at(string $base, string $rule, DateTimeImmutable $now): ?DateTimeImmutable
{
    $b = new DateTimeImmutable($base);
    if ($b > $now) return null;
    if ($rule === 'none') return $b;
    $last = $b;
    for ($n = skip_n($b, $rule, $now); ($t = nth($b, $rule, $n)) <= $now; $n++) $last = $t;
    return $last;
}
