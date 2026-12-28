<?php
require_once __DIR__ . '/qr.php';

/**
 * Business cards, drawn as SVG at 90 x 55 mm (10 units to the millimetre).
 * Backgrounds run 3 mm past every edge, so a printer can trim the card cleanly.
 */

/** Width of each character from space to ~, in hundredths of the text size. Measured from the font files. */
const GLYPHS = [
    'm7' => '28 29 44 72 64 88 73 23 36 36 43 60 26 39 26 39 68 39 59 59 69 60 64 62 66 64 26 26 60 60 60 59 104 77 77 72 83 67 64 77 81 33 54 74 60 96 81 84 73 84 74 64 62 79 75 116 71 68 67 37 39 37 60 50 60 62 69 59 69 63 39 70 69 30 31 66 30 105 69 66 69 69 43 53 44 69 60 94 60 60 54 39 31 39 60',
    'p4' => '27 30 29 84 62 76 74 16 45 45 49 68 20 55 21 48 63 32 58 59 63 63 64 55 63 63 21 26 56 72 54 52 101 67 61 77 71 51 50 78 69 25 53 60 43 86 70 79 58 79 61 59 54 68 68 98 62 58 54 42 66 42 63 73 26 68 68 61 68 62 33 68 64 25 25 52 25 103 64 64 68 68 37 52 36 64 56 82 48 56 46 46 29 46 52',
    'p5' => '26 32 32 87 65 79 76 17 49 49 50 71 23 59 24 51 64 35 58 59 65 64 64 56 64 64 25 30 61 77 59 54 103 70 63 77 71 52 52 77 71 26 56 63 44 88 72 78 60 79 63 60 56 69 69 100 66 61 56 49 72 48 65 80 25 68 68 60 68 62 33 68 65 26 26 55 26 104 65 64 68 68 38 53 37 65 58 83 50 58 47 52 32 52 55',
];

function lum(string $hex): float
{
    $l = 0;
    foreach ([[1, .2126], [3, .7152], [5, .0722]] as [$i, $w]) { $c = hexdec(substr($hex, $i, 2)) / 255; $l += $w * ($c <= .03928 ? $c / 12.92 : (($c + .055) / 1.055) ** 2.4); }
    return $l;
}
function contrast(string $a, string $b): float { $x = lum($a); $y = lum($b); return (max($x, $y) + .05) / (min($x, $y) + .05); }
function blend(string $a, string $b, float $t): string
{
    $h = '#';
    foreach ([1, 3, 5] as $i) $h .= str_pad(dechex((int) round(hexdec(substr($a, $i, 2)) * (1 - $t) + hexdec(substr($b, $i, 2)) * $t)), 2, '0', STR_PAD_LEFT);
    return $h;
}
/** The colour, moved towards white or black until it can be read on this background. */
function readable(string $c, string $on, float $need = 4.5): string
{
    $to = lum($on) > .2 ? '#000000' : '#ffffff';
    for ($t = 0; $t < 1; $t += .06) if (contrast($x = blend($c, $to, $t), $on) >= $need) return $x;
    return $to;
}
/** A background from the chosen colour, with the text colour that suits it. */
function backdrop(string $c): array { return contrast($c, '#ffffff') >= 3 ? [readable($c, '#ffffff', 4.6), '#ffffff'] : [$c, '#14161b']; }

function text_width(string $s, string $font): float
{
    static $g = [];
    $g[$font] ??= explode(' ', GLYPHS[$font]);
    $w = 0;
    foreach (mb_str_split($s) as $c) { $o = mb_ord($c); if ($o > 126) { $a = @iconv('UTF-8', 'ASCII//TRANSLIT', $c); $o = $a !== false && $a !== '' && $a !== '?' ? ord($a[strlen($a) - 1]) : 87; } $w += $g[$font][$o - 32] ?? 90; }
    return $w / 100;
}

/** Text that always fits: made smaller, and a long name goes on two lines (the second at $y). Nothing is ever cut off. */
function put(float $x, float $y, string $s, float $size, float $max, string $fill, string $font = 'p4', string $anchor = 'start', float $gap = 0): string
{
    if ($s === '') return '';
    $w = text_width($s, $font) + $gap * mb_strlen($s) / $size;
    if ($font === 'm7' && $max / $w < $size * .7 && str_contains($s, ' ')) {
        $best = null;
        $words = explode(' ', $s);
        for ($i = 1; $i < count($words); $i++) { $l = [implode(' ', array_slice($words, 0, $i)), implode(' ', array_slice($words, $i))]; $m = max(text_width($l[0], $font), text_width($l[1], $font)); if (!$best || $m < $best[0]) $best = [$m, $l]; }
        $z = min($size * .72, $max / ($best[0] + $gap * mb_strlen($best[1][0]) / $size));
        return line($x, $y - $z * 1.12, $best[1][0], $z, $fill, $font, $anchor, $gap) . line($x, $y, $best[1][1], $z, $fill, $font, $anchor, $gap);
    }
    return line($x, $y, $s, min($size, $max / $w), $fill, $font, $anchor, $gap);
}
function line(float $x, float $y, string $s, float $size, string $fill, string $font, string $anchor, float $gap): string
{
    [$fam, $wt] = ['m7' => ['Montserrat', 700], 'p4' => ['Poppins', 400], 'p5' => ['Poppins', 500]][$font];
    return '<text x="' . $x . '" y="' . round($y, 1) . '" font-family="' . $fam . ', sans-serif" font-weight="' . $wt . '" font-size="' . round($size, 1) . '" fill="' . $fill . '"' . ($anchor !== 'start' ? ' text-anchor="' . $anchor . '"' : '') . ($gap ? ' letter-spacing="' . $gap . '"' : '') . '>' . e($s) . '</text>';
}

/** Break text over a few lines. */
function wrap(string $s, float $size, float $max, int $lines, string $font = 'p4'): array
{
    $out = ['']; 
    foreach (preg_split('/\s+/', trim($s)) as $w) {
        $try = trim(end($out) . " $w");
        if (end($out) !== '' && text_width($try, $font) * $size > $max && count($out) < $lines) $out[] = $w; else $out[count($out) - 1] = $try;
    }
    return array_filter($out, 'strlen');
}

/** An icon from icons.svg, drawn in place so the picture can be downloaded on its own. */
function glyph(string $n, float $x, float $y, float $size, string $color): string
{
    static $all = null;
    $all ??= (string) file_get_contents(ROOT . '/assets/icons.svg');
    if (!preg_match('~<symbol id="' . preg_quote($n, '~') . '"([^>]*)>(.*?)</symbol>~s', $all, $m)) return '';
    $at = str_contains($m[1], 'stroke=') ? 'fill="none" stroke="' . $color . '" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"' : 'fill="' . $color . '"';
    return '<g transform="translate(' . $x . ' ' . $y . ') scale(' . round($size / 24, 3) . ')" ' . $at . '>' . $m[2] . '</g>';
}

const HEX = 'M150 34 198 62V118L150 146 102 118V62Z';

/** Colours, addresses and drawing helpers for one card. */
function card_kit(array $c): array
{
    $hex = fn($v, $d) => preg_match('/^#[0-9a-f]{6}$/i', (string) $v) ? strtolower($v) : $d;
    $a = $hex($c['color1'] ?? '', '#ff014f'); $b = $hex($c['color2'] ?? '', '#1b1d21');
    $base = defined('OFFICE') ? '../' : '';
    $rows = [];
    foreach ([['phone', 'phone'], ['phone2', 'phone'], ['email', 'mail'], ['website', 'globe'], ['address', 'map-pin']] as [$f, $i]) if (($v = trim((string) ($c[$f] ?? ''))) !== '') $rows[] = [$i, $f === 'website' ? preg_replace('~^https?://(www\.)?|/$~i', '', $v) : $v];
    /** Logo, or the first letter of the company in a hexagon. $pos: xMin, xMid or xMax */
    $logo = function (float $x, float $y, float $w, float $h, string $ink, string $accent, string $pos = 'xMin') use ($c, $base): string {
        if (($c['logo'] ?? '') !== '') {
            $src = e($c['logo'] === '~' ? '' : $base . 'uploads/' . $c['logo']); $p = empty($c['plate']) ? 0 : 14;
            return ($p ? '<rect x="' . $x . '" y="' . $y . '" width="' . $w . '" height="' . $h . '" rx="14" fill="#fff"/>' : '')
                . '<image data-f="logo" href="' . $src . '" x="' . ($x + $p) . '" y="' . ($y + $p) . '" width="' . ($w - 2 * $p) . '" height="' . ($h - 2 * $p) . '" preserveAspectRatio="' . ($p ? 'xMid' : $pos) . 'YMid meet"/>';
        }
        $l = mb_strtoupper(mb_substr(trim(($c['company'] ?? '') !== '' ? $c['company'] : ($c['name'] ?? '')), 0, 1)) ?: 'S';
        $k = $h / 122; $lx = ['xMin' => $x - 96 * $k, 'xMid' => $x + $w / 2 - 150 * $k, 'xMax' => $x + $w - 204 * $k][$pos];
        return '<g transform="translate(' . round($lx, 1) . ' ' . round($y - 29 * $k, 1) . ') scale(' . round($k, 3) . ')" fill="none" stroke-width="10" stroke-linejoin="round" stroke-linecap="round"><path stroke="' . $accent . '" d="' . HEX . '"/>'
            . ($l === 'S' ? '<path stroke="' . $ink . '" d="M172 74 150 61 128 74V87L172 100V113L150 126 128 113"/>' : '<text x="150" y="110" text-anchor="middle" stroke="none" fill="' . $ink . '" font-family="Montserrat, sans-serif" font-weight="700" font-size="56">' . e($l) . '</text>') . '</g>';
    };
    static $id = 0; $id++;
    $photo = function (float $cx, float $cy, float $r, string $ring) use ($c, $base, $id): string {
        if (($c['photo'] ?? '') === '') return '';
        $src = e($c['photo'] === '~' ? '' : $base . 'uploads/' . $c['photo']);
        return '<clipPath id="cp' . $id . '"><circle cx="' . $cx . '" cy="' . $cy . '" r="' . $r . '"/></clipPath><circle cx="' . $cx . '" cy="' . $cy . '" r="' . ($r + 8) . '" fill="' . $ring . '"/>'
            . '<image data-f="photo" href="' . $src . '" x="' . ($cx - $r) . '" y="' . ($cy - $r) . '" width="' . 2 * $r . '" height="' . 2 * $r . '" preserveAspectRatio="xMidYMid slice" clip-path="url(#cp' . $id . ')"/>';
    };
    return [$a, $b, $rows, $logo, $photo, "g$id"];
}

/** Contact lines, the last one ending at $bottom. */
function card_rows(array $rows, float $x, float $bottom, float $max, string $ink, string $accent, float $step = 43): string
{
    $h = ''; $y = $bottom - $step * (count($rows) - 1);
    foreach ($rows as [$i, $t]) { $h .= glyph($i, $x, $y - 22, 27, $accent) . put($x + 44, $y, $t, 25, $max - 44, $ink); $y += $step; }
    return $h;
}

function card_qr(string $url, float $x, float $y, float $s): string
{
    [$d, $n] = qr_path($url); $k = $s / ($n + 6);
    return '<rect x="' . $x . '" y="' . $y . '" width="' . $s . '" height="' . $s . '" rx="16" fill="#fff"/><path transform="translate(' . ($x + 3 * $k) . ' ' . ($y + 3 * $k) . ') scale(' . round($k, 4) . ')" fill="#14161b" shape-rendering="crispEdges" d="' . $d . '"/>';
}

/** @param string $side front or back. $url is where the QR code leads. */
function card_svg(array $c, string $side, string $url): string
{
    [$a, $b, $rows, $logo, $photo, $gid] = card_kit($c);
    $t = fn(string $k) => trim((string) ($c[$k] ?? ''));
    $svc = array_slice(lines($t('services')), 0, 4);
    $full = fn(string $f) => '<path fill="' . $f . '" d="M-30-30H930V580H-30Z"/>';
    $hex = fn(float $x, float $y, float $k, string $col, float $o, float $w = 5) => '<path transform="translate(' . ($x - 150 * $k) . ' ' . ($y - 90 * $k) . ') scale(' . $k . ')" d="' . HEX . '" fill="none" stroke="' . $col . '" stroke-opacity="' . $o . '" stroke-width="' . round($w / $k, 2) . '" stroke-linejoin="round"/>';
    $hasPhoto = $t('photo') !== '';
    /** Company, tagline and services, used on most backs. */
    $about = function (float $x, float $y, float $max, string $ink, string $accent, string $soft) use ($t, $svc): string {
        $h = put($x, $y, $t('company') ?: $t('name'), 44, $max, $ink, 'm7'); $y += 40;
        foreach (wrap($t('tagline'), 24, $max, 2) as $l) { $h .= put($x, $y, $l, 24, $max, $soft); $y += 32; }
        $y = max($y + 26, 498 - 41 * (count($svc) - 1));
        foreach ($svc as $s) { $h .= '<circle cx="' . ($x + 6) . '" cy="' . ($y - 8) . '" r="5.5" fill="' . $accent . '"/>' . put($x + 28, $y, $s, 24, $max - 28, $ink); $y += 41; }
        return $h;
    };
    [$pa, $ia] = backdrop($a); [$pb, $ib] = backdrop($b); $soft = fn(string $ink, string $bg) => blend($ink, $bg, .22);
    $front = $side === 'front'; $h = '';
    switch ($c['design'] ?? 'studio') {
        case 'split':
            if ($front) {
                $h = $full('#ffffff') . '<path fill="' . $pa . '" d="M-30-30H318V580H-30Z"/>' . $hex(-6, 6, 2.5, $ia, .18, 6) . $hex(-6, 6, 1.7, $ia, .18, 6)
                    . ($hasPhoto ? $photo(159, 205, 104, blend($pa, $ia, .85)) : $logo(69, 110, 180, 180, $ia, $ia, 'xMid')) . put(159, 392, $t('company'), 29, 258, $ia, 'm7', 'middle');
                $y = 428; foreach (wrap($t('tagline'), 19, 250, 2) as $l) { $h .= put(159, $y, $l, 19, 256, $ia, 'p4', 'middle'); $y += 26; }
                $h .= put(372, 126, $t('name'), 50, 478, '#14161b', 'm7') . put(372, 170, $t('job'), 26, 478, readable($a, '#ffffff'), 'p5') . '<path d="M372 208H440" stroke="' . $a . '" stroke-width="6" stroke-linecap="round"/>' . card_rows($rows, 372, 490, 478, '#2c3038', readable($a, '#ffffff'));
            } else $h = $full('#ffffff') . '<path fill="' . $pa . '" d="M582-30H930V580H582Z"/>' . $hex(890, 20, 3.1, $ia, .16, 6) . $hex(890, 20, 2.2, $ia, .16, 6)
                    . $logo(56, 54, 260, 104, '#14161b', $a) . $about(56, 226, 476, '#14161b', $a, '#4a505c') . card_qr($url, 627, 134, 228) . put(741, 408, 'Scan to save', 24, 260, $ia, 'p5', 'middle') . put(741, 438, 'my contact', 24, 260, $ia, 'p5', 'middle');
            break;
        case 'clean':
            $ink = lum($b) < .12 ? $b : '#14161b'; $ac = readable($a, '#ffffff');
            if ($front) {
                $h = $full('#ffffff') . '<circle cx="900" cy="560" r="330" fill="' . $a . '" fill-opacity=".12"/><circle cx="900" cy="560" r="240" fill="' . $pa . '"/>'
                    . ($hasPhoto ? $photo(752, 170, 104, $pa) : '') . $logo(752, 420, 100, 92, $ia, $ia, 'xMid')
                    . put(58, 118, $t('name'), 58, $hasPhoto ? 556 : 780, $ink, 'm7') . put(58, 164, $t('job'), 28, $hasPhoto ? 556 : 780, $ac, 'p5') . put(58, 202, $t('company'), 25, $hasPhoto ? 556 : 780, '#4a505c') . card_rows($rows, 58, 492, 540, '#2c3038', $ac);
            } else $h = $full($pb) . '<circle cx="900" cy="560" r="330" fill="' . $a . '" fill-opacity=".2"/><circle cx="900" cy="560" r="240" fill="' . $pa . '"/>' . $logo(58, 54, 260, 104, $ib, readable($a, $pb, 3)) . $about(58, 226, 480, $ib, readable($a, $pb, 3), $soft($ib, $pb))
                    . card_qr($url, 612, 62, 230) . put(727, 326, 'Scan to save my contact', 21, 260, $ib, 'p5', 'middle');
            break;
        case 'wave':
            [$p1, $i1] = backdrop($a); [$p2, $i2] = backdrop($b);
            if ($i1 !== $i2) { $p2 = blend($p1, $i1 === '#ffffff' ? '#000000' : '#ffffff', .35); }
            $grad = '<linearGradient id="' . $gid . '" x1="0" y1="0" x2="1" y2=".7"><stop offset="0" stop-color="' . $p1 . '"/><stop offset="1" stop-color="' . $p2 . '"/></linearGradient>';
            if ($front) {
                $two = count($rows) > 3; $l = $two ? array_slice($rows, 0, (int) ceil(count($rows) / 2)) : $rows; $r = $two ? array_slice($rows, count($l)) : [];
                $max = $two ? 380 : 540; $ac = readable($a, '#ffffff');
                $h = $full('#ffffff') . $grad . '<path fill="' . $a . '" fill-opacity=".22" d="M-30-30H930V262C740 402 480 236 250 338 130 390 40 392-30 362Z"/><path fill="url(#' . $gid . ')" d="M-30-30H930V232C740 372 500 206 262 308 140 360 40 362-30 330Z"/>'
                    . ($hasPhoto ? $photo(752, 168, 108, '#ffffff') : $logo(742, 58, 104, 104, $i1, $i1, 'xMax')) . put(58, 128, $t('name'), 54, $hasPhoto ? 550 : 640, $i1, 'm7') . put(58, 172, $t('job'), 27, $hasPhoto ? 550 : 640, $i1, 'p5') . put(58, 210, $t('company'), 24, $hasPhoto ? 550 : 640, $soft($i1, $p1))
                    . card_rows($l, 58, $two || count($rows) > 2 ? 500 : 480, $max, '#2c3038', $ac, count($l) > 2 ? 40 : 46) . card_rows($r, 476, count($l) > count($r) ? 500 - (count($l) - count($r)) * (count($l) > 2 ? 40 : 46) : 500, $max, '#2c3038', $ac, count($l) > 2 ? 40 : 46);
            } else $h = $full('url(#' . $gid . ')') . $grad . '<path fill="' . $i1 . '" fill-opacity=".09" d="M-30 330C160 250 330 470 560 380 740 310 830 380 930 330V580H-30Z"/><path fill="' . $i1 . '" fill-opacity=".09" d="M-30 420C180 340 340 530 580 450 740 398 840 460 930 420V580H-30Z"/>'
                    . $logo(58, 54, 260, 104, $i1, $i1) . $about(58, 226, 480, $i1, $i1, $soft($i1, $p1)) . card_qr($url, 606, 126, 236) . put(724, 398, 'Scan to save my contact', 21, 260, $i1, 'p5', 'middle');
            break;
        case 'executive':
            $ac = readable($a, $pb, 4.5); $s2 = $soft($ib, $pb);
            $frame = '<path d="M62 34H838A28 28 0 0 0 866 62V488A28 28 0 0 0 838 516H62A28 28 0 0 0 34 488V62A28 28 0 0 0 62 34Z" fill="none" stroke="' . $ac . '" stroke-width="2.5"/>';
            if ($front) {
                $h = $full($pb) . $frame . $logo(350, 74, 200, 84, $ib, $ac, 'xMid') . put(450, 238, $t('name'), 46, 740, $ib, 'm7', 'middle', 1.5) . put(450, 280, implode(', ', array_filter([$t('job'), $t('company')])), 24, 740, $ac, 'p5', 'middle') . '<path d="M330 318H434M466 318H570" stroke="' . $ac . '" stroke-width="2"/><path d="M450 309 459 318 450 327 441 318Z" fill="' . $ac . '"/>';
                $y = 374; foreach (array_chunk($rows, 2) as $pair) {
                    $w = 0; foreach ($pair as [, $x]) $w += min(340, 38 + text_width($x, 'p4') * 23); $w += (count($pair) - 1) * 46; $x0 = 450 - $w / 2;
                    foreach ($pair as [$i, $x]) { $h .= glyph($i, $x0, $y - 20, 24, $ac) . put($x0 + 38, $y, $x, 23, 302, $s2); $x0 += min(340, 38 + text_width($x, 'p4') * 23) + 46; }
                    $y += 46;
                }
            } else {
                $h = $full($pb) . $frame . $logo(330, 66, 240, 84, $ib, $ac, 'xMid') . put(450, 208, $t('company') ?: $t('name'), 40, 740, $ib, 'm7', 'middle', 1) . put(450, 244, $t('tagline'), 22, 740, $s2, 'p4', 'middle') . card_qr($url, 365, 272, 170) . put(450, 482, implode('  ·  ', $svc) ?: 'Scan to save my contact', 20, 750, $s2, 'p4', 'middle');
            }
            break;
        default: // studio
            $ac = readable($a, $pb, 4.5);
            if ($front) {
                $h = $full($pb) . '<path fill="' . blend($pa, '#000000', .28) . '" d="M668-30H930V580H556Z"/><path fill="' . $pa . '" d="M702-30H930V580H590Z"/>' . $hex(905, 500, 2.5, $ia, .2, 6) . $hex(905, 500, 1.7, $ia, .2, 6)
                    . ($hasPhoto ? $photo(757, 262, 102, $ia) : $logo(672, 180, 186, 186, $ia, $ia, 'xMid')) . put(56, 124, $t('name'), 52, 560, $ib, 'm7') . put(56, 168, $t('job'), 27, 540, $ac, 'p5') . put(56, 206, $t('company'), 24, 530, $soft($ib, $pb)) . card_rows($rows, 56, 494, 500, $ib, $ac);
            } else $h = $full($pa) . '<path fill="' . $pb . '" d="M-30-30H620L508 580H-30Z"/><path fill="' . blend($pa, '#000000', .28) . '" d="M620-30H654L542 580H508Z"/>' . $hex(905, 40, 2.5, $ia, .2, 6) . $hex(905, 40, 1.7, $ia, .2, 6)
                    . $logo(56, 54, 240, 104, $ib, $ac) . $about(56, 226, 446, $ib, $ac, $soft($ib, $pb)) . card_qr($url, 634, 158, 212) . put(740, 408, 'Scan to save', 23, 240, $ia, 'p5', 'middle') . put(740, 437, 'my contact', 23, 240, $ia, 'p5', 'middle');
    }
    return '<svg class="bcard" data-side="' . ($front ? 'front' : 'back') . '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 900 550" role="img" aria-label="' . e(($front ? 'Front' : 'Back') . ' of the business card of ' . $t('name')) . '">' . $h . '</svg>';
}

/** The card as a contact file that phones and address books can open. */
function vcard(array $c, string $url): string
{
    $x = fn(string $s) => str_replace(['\\', "\n", ',', ';'], ['\\\\', '\\n', '\\,', '\\;'], str_replace("\r", '', trim($s)));
    $w = preg_split('/\s+/', trim($c['name'])); $last = count($w) > 1 ? array_pop($w) : ''; $first = array_shift($w) ?? '';
    $l = ['BEGIN:VCARD', 'VERSION:3.0', 'N:' . $x($last) . ';' . $x($first) . ';' . $x(implode(' ', $w)) . ';;', 'FN:' . $x($c['name'])];
    if ($c['company'] !== '') $l[] = 'ORG:' . $x($c['company']);
    if ($c['job'] !== '') $l[] = 'TITLE:' . $x($c['job']);
    $seen = [];
    foreach (['phone' => 'CELL,VOICE', 'phone2' => 'WORK,VOICE', 'whatsapp' => 'CELL'] as $f => $type) { $n = preg_replace('/[^\d+]/', '', $c[$f]); if ($n !== '' && !isset($seen[$n])) { $seen[$n] = 1; $l[] = "TEL;TYPE=$type:$n"; } }
    if ($c['email'] !== '') $l[] = 'EMAIL;TYPE=INTERNET:' . $x($c['email']);
    if ($c['website'] !== '') $l[] = 'URL:' . $c['website'];
    $l[] = "URL:$url";
    if ($c['address'] !== '') $l[] = 'ADR;TYPE=WORK:;;' . $x($c['address']) . ';;;;';
    if ($c['tagline'] !== '') $l[] = 'NOTE:' . $x($c['tagline']);
    $f = ROOT . '/uploads/' . $c['photo'];
    if ($c['photo'] !== '' && function_exists('imagecreatefromstring') && ($img = @imagecreatefromstring((string) @file_get_contents($f)))) {
        $s = min(imagesx($img), imagesy($img)); $o = imagecreatetruecolor(320, 320); imagefill($o, 0, 0, 0xFFFFFF);
        imagecopyresampled($o, $img, 0, 0, intdiv(imagesx($img) - $s, 2), intdiv(imagesy($img) - $s, 2), 320, 320, $s, $s);
        ob_start(); imagejpeg($o, null, 80); $l[] = 'PHOTO;ENCODING=b;TYPE=JPEG:' . base64_encode(ob_get_clean());
    }
    $l[] = 'END:VCARD';
    $out = '';
    foreach ($l as $line) { // lines are folded at 75 bytes, never inside a character
        $first = true;
        while (strlen($line) > 74) { $p = mb_strcut($line, 0, $first ? 74 : 73, 'UTF-8'); $out .= ($first ? '' : ' ') . $p . "\r\n"; $line = substr($line, strlen($p)); $first = false; }
        $out .= ($first ? '' : ' ') . $line . "\r\n";
    }
    return $out;
}
