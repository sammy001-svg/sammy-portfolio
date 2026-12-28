<?php
/** QR code (ISO 18004), text up to about 660 characters, medium error correction. Returns rows of 0 and 1. */
function qr_matrix(string $text): array
{
    $ecLen = [0, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24, 28, 28, 26, 26, 26];
    $blocks = [0, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10, 10, 11, 13, 14, 16];
    $raw = function (int $v): int {
        $r = (16 * $v + 128) * $v + 64;
        if ($v >= 2) { $n = intdiv($v, 7) + 2; $r -= (25 * $n - 10) * $n - 55; if ($v >= 7) $r -= 36; }
        return intdiv($r, 8);
    };
    for ($v = 1; ; $v++) {
        if ($v > 20) throw new LengthException('Too long for a QR code.');
        $cap = $raw($v) - $ecLen[$v] * $blocks[$v];
        if (4 + ($v < 10 ? 8 : 16) + 8 * strlen($text) <= $cap * 8) break;
    }
    // Data
    $bits = '0100' . str_pad(decbin(strlen($text)), $v < 10 ? 8 : 16, '0', STR_PAD_LEFT);
    foreach (str_split($text) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    $bits .= str_repeat('0', min(4, $cap * 8 - strlen($bits)));
    $bits .= str_repeat('0', -strlen($bits) & 7);
    $data = array_map('bindec', str_split($bits, 8));
    for ($p = 0xEC; count($data) < $cap; $p ^= 0xEC ^ 0x11) $data[] = $p;
    // Error correction
    $mul = function (int $x, int $y): int { $z = 0; for ($i = 7; $i >= 0; $i--) { $z = ($z << 1) ^ (($z >> 7) * 0x11D); $z ^= (($y >> $i) & 1) * $x; } return $z; };
    $deg = $ecLen[$v]; $gen = array_fill(0, $deg, 0); $gen[$deg - 1] = 1; $root = 1;
    for ($i = 0; $i < $deg; $i++) { for ($j = 0; $j < $deg; $j++) { $gen[$j] = $mul($gen[$j], $root); if ($j + 1 < $deg) $gen[$j] ^= $gen[$j + 1]; } $root = $mul($root, 2); }
    $nb = $blocks[$v]; $total = $raw($v); $short = $nb - $total % $nb; $len = intdiv($total, $nb);
    $dat = []; $ecc = []; $k = 0;
    for ($i = 0; $i < $nb; $i++) {
        $d = array_slice($data, $k, $len - $deg + ($i < $short ? 0 : 1)); $k += count($d);
        $r = array_fill(0, $deg, 0);
        foreach ($d as $b) { $f = $b ^ array_shift($r); $r[] = 0; foreach ($gen as $j => $g) $r[$j] ^= $mul($g, $f); }
        $dat[] = $d; $ecc[] = $r;
    }
    $all = [];
    for ($i = 0; $i <= $len - $deg; $i++) foreach ($dat as $d) if (isset($d[$i])) $all[] = $d[$i];
    for ($i = 0; $i < $deg; $i++) foreach ($ecc as $d) $all[] = $d[$i];
    // Fixed patterns
    $n = $v * 4 + 17; $m = $fix = array_fill(0, $n, array_fill(0, $n, 0));
    $set = function (int $x, int $y, $on) use (&$m, &$fix) { $m[$y][$x] = (int) $on; $fix[$y][$x] = 1; };
    for ($i = 0; $i < $n; $i++) { $set(6, $i, $i % 2 === 0); $set($i, 6, $i % 2 === 0); }
    foreach ([[3, 3], [$n - 4, 3], [3, $n - 4]] as [$cx, $cy]) for ($dy = -4; $dy <= 4; $dy++) for ($dx = -4; $dx <= 4; $dx++) {
        $x = $cx + $dx; $y = $cy + $dy; $q = max(abs($dx), abs($dy));
        if ($x >= 0 && $x < $n && $y >= 0 && $y < $n) $set($x, $y, $q !== 2 && $q !== 4);
    }
    $al = [];
    if ($v > 1) { $c = intdiv($v, 7) + 2; $step = intdiv($v * 8 + $c * 3 + 5, $c * 4 - 4) * 2; $al = [6]; for ($i = $c - 2, $pos = $n - 7; $i >= 0; $i--, $pos -= $step) array_splice($al, 1, 0, [$pos]); }
    $last = count($al) - 1;
    foreach ($al as $i => $ax) foreach ($al as $j => $ay) {
        if (($i === 0 && $j === 0) || ($i === 0 && $j === $last) || ($i === $last && $j === 0)) continue;
        for ($dy = -2; $dy <= 2; $dy++) for ($dx = -2; $dx <= 2; $dx++) $set($ax + $dx, $ay + $dy, max(abs($dx), abs($dy)) !== 1);
    }
    $format = function (int $mask) use ($set, $n) {
        $r = $mask; for ($i = 0; $i < 10; $i++) $r = ($r << 1) ^ (($r >> 9) * 0x537);
        $b = ($mask << 10 | $r) ^ 0x5412; $g = fn(int $i) => ($b >> $i) & 1;
        for ($i = 0; $i <= 5; $i++) $set(8, $i, $g($i));
        $set(8, 7, $g(6)); $set(8, 8, $g(7)); $set(7, 8, $g(8));
        for ($i = 9; $i < 15; $i++) $set(14 - $i, 8, $g($i));
        for ($i = 0; $i < 8; $i++) $set($n - 1 - $i, 8, $g($i));
        for ($i = 8; $i < 15; $i++) $set(8, $n - 15 + $i, $g($i));
        $set(8, $n - 8, 1);
    };
    $format(0);
    if ($v >= 7) {
        $r = $v; for ($i = 0; $i < 12; $i++) $r = ($r << 1) ^ (($r >> 11) * 0x1F25);
        $b = $v << 12 | $r;
        for ($i = 0; $i < 18; $i++) { $on = ($b >> $i) & 1; $x = $n - 11 + $i % 3; $y = intdiv($i, 3); $set($x, $y, $on); $set($y, $x, $on); }
    }
    // Place the data
    $i = 0; $end = count($all) * 8;
    for ($right = $n - 1; $right >= 1; $right -= 2) {
        if ($right === 6) $right = 5;
        for ($k = 0; $k < $n; $k++) for ($j = 0; $j < 2; $j++) {
            $x = $right - $j; $y = (($right + 1) & 2) === 0 ? $n - 1 - $k : $k;
            if (!$fix[$y][$x] && $i < $end) { $m[$y][$x] = ($all[$i >> 3] >> (7 - ($i & 7))) & 1; $i++; }
        }
    }
    // Try every mask and keep the clearest
    $rule = [fn($x, $y) => ($x + $y) % 2, fn($x, $y) => $y % 2, fn($x, $y) => $x % 3, fn($x, $y) => ($x + $y) % 3, fn($x, $y) => (intdiv($x, 3) + intdiv($y, 2)) % 2,
        fn($x, $y) => $x * $y % 2 + $x * $y % 3, fn($x, $y) => ($x * $y % 2 + $x * $y % 3) % 2, fn($x, $y) => (($x + $y) % 2 + $x * $y % 3) % 2];
    $base = $m; $best = null; $low = PHP_INT_MAX;
    foreach ($rule as $k => $f) {
        $m = $base;
        for ($y = 0; $y < $n; $y++) for ($x = 0; $x < $n; $x++) if (!$fix[$y][$x] && $f($x, $y) === 0) $m[$y][$x] ^= 1;
        $format($k);
        $score = 0; $dark = 0; $lines = [];
        for ($y = 0; $y < $n; $y++) { $lines[] = implode('', $m[$y]); $lines[] = implode('', array_column($m, $y)); $dark += array_sum($m[$y]); }
        foreach ($lines as $l) {
            preg_match_all('/0{5,}|1{5,}/', $l, $runs); foreach ($runs[0] as $r) $score += strlen($r) - 2;
            $score += 40 * preg_match_all('/(?=00001011101|10111010000)/', "0000{$l}0000");
        }
        for ($y = 0; $y < $n - 1; $y++) for ($x = 0; $x < $n - 1; $x++) if ($m[$y][$x] === $m[$y][$x + 1] && $m[$y][$x] === $m[$y + 1][$x] && $m[$y][$x] === $m[$y + 1][$x + 1]) $score += 3;
        $score += 10 * (int) floor(abs($dark * 20 - $n * $n * 10) / ($n * $n));
        if ($score < $low) { $low = $score; $best = $m; }
    }
    return $best;
}

/** The dark squares as one SVG path, one unit each. Returns [path, size]. */
function qr_path(string $text): array
{
    $m = qr_matrix($text); $d = '';
    foreach ($m as $y => $r) { preg_match_all('/1+/', implode('', $r), $x, PREG_OFFSET_CAPTURE); foreach ($x[0] as [$run, $at]) $d .= "M$at {$y}h" . strlen($run) . 'v1h-' . strlen($run) . 'z'; }
    return [$d, count($m)];
}

function qr_svg(string $text, string $label): string
{
    [$d, $n] = qr_path($text);
    return '<svg class="qr" viewBox="-4 -4 ' . ($n + 8) . ' ' . ($n + 8) . '" role="img" aria-label="' . e($label) . '" shape-rendering="crispEdges"><path fill="#fff" d="M-4-4h' . ($n + 8) . 'v' . ($n + 8) . 'h-' . ($n + 8) . 'z"/><path fill="#14161b" d="' . $d . '"/></svg>';
}
