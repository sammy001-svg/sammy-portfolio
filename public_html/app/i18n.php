<?php
/**
 * The website in other languages. Pages are written in English and translated on their way out:
 * the fixed words come from app/lang/words.php, and my own words from the translations I type in the office.
 * Anything without a translation stays in English. The office, emails and shared documents are not translated.
 */
const LANGS = ['en' => ['English', 'EN'], 'sw' => ['Kiswahili', 'SW'], 'ar' => ['العربية', 'AR']];

/** Languages visitors can choose. @return string[] */
function langs_on(): array { return array_values(array_diff(array_keys(LANGS), array_diff(explode(',', setting('lang_off')), ['en']))); }

function lang(): string
{
    static $l = null;
    if ($l !== null) return $l;
    if (defined('OFFICE') || PHP_SAPI === 'cli' || !empty($GLOBALS['no_lang'])) return 'en';
    $ask = is_string($_GET['lang'] ?? null) ? $_GET['lang'] : ''; $was = is_string($_COOKIE['lang_pf'] ?? null) ? $_COOKIE['lang_pf'] : ''; $on = langs_on();
    if (in_array($ask, $on, true)) { if ($ask !== $was && !headers_sent()) setcookie('lang_pf', $ask, ['expires' => time() + 31536000, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https()]); return $l = $ask; }
    return $l = in_array($was, $on, true) ? $was : 'en';
}

/** Fixed words of a language: exact ones, and ones with a changing part written as {}. @return array{0:array<string,string>,1:array} */
function lang_words(string $l): array
{
    static $all = [];
    if (isset($all[$l])) return $all[$l];
    $exact = []; $pats = [];
    static $list = null; $list ??= require ROOT . '/app/lang/words.php'; $at = array_search($l, array_keys(LANGS), true);
    foreach ($at ? $list : [] as $row) {
        [$k, $v] = [$row[0], $row[$at]];
        if (str_contains($k, '{}')) $pats[] = ['/^' . implode('(.+?)', array_map(fn($x) => preg_quote($x, '/'), explode('{}', $k))) . '$/us', $v]; else $exact[$k] = $v;
    }
    return $all[$l] = [$exact, $pats];
}
/** Translations I typed. @return array<string,string> hash => text */
function lang_mine(string $l): array
{
    static $all = [];
    if (!isset($all[$l])) { try { $all[$l] = array_column(rows('SELECT hash, txt FROM {translations} WHERE lang=?', [$l]), 'txt', 'hash'); } catch (PDOException) { $all[$l] = []; } }
    return $all[$l];
}
function text_key(string $s): string { return trim(preg_replace('/\s+/u', ' ', $s)); }

const DATE_TEXT = '/^(?:(?:Mon|Tue|Wed|Thu|Fri|Sat|Sun|Monday|Tuesday|Wednesday|Thursday|Friday|Saturday|Sunday)\b)?(?:,? ?\d{1,2}\b)?(?: ?(?:January|February|March|April|May|June|July|August|September|October|November|December|Jan|Feb|Mar|Apr|Jun|Jul|Aug|Sep|Oct|Nov|Dec)\b)?(?: \d{4})?(?:, \d\d:\d\d)?$/';

/** One piece of text in the visitor's language. */
function tt(string $s, ?string $l = null): string
{
    $l ??= lang();
    if ($l === 'en' || !preg_match('/\p{L}/u', $s)) return $s;
    return tt_find(text_key($s), $l) ?? $s;
}
function tt_find(string $k, string $l, bool $own = true): ?string
{
    if ($own && ($x = lang_mine($l)[md5($k)] ?? '') !== '') return $x;
    [$exact, $pats] = lang_words($l);
    if (isset($exact[$k])) return $exact[$k];
    if (preg_match(DATE_TEXT, $k)) return preg_replace_callback('/[A-Za-z]+/', fn($m) => $exact[$m[0]] ?? $exact[date('F', strtotime("1 $m[0] 2000"))] ?? $m[0], $k);
    foreach ($pats as [$re, $out]) if (preg_match($re, $k, $m)) {
        $n = 0; // {} are filled in order, {1} and {2} by place
        return preg_replace_callback('/\{(\d?)\}/', function ($x) use ($m, &$n, $l) { $i = $x[1] !== '' ? (int) $x[1] : ++$n; return tt($m[$i] ?? '', $l); }, $out);
    }
    return null;
}
/** Longer text, line by line, with its marks for headings and lists left in place. */
function own_lines(string $s): string
{
    if (lang() === 'en') return $s;
    return implode("\n", array_map(fn($x) => preg_match('/^(\s*(?:## |[-•] )?)(.*)$/us', $x, $m) ? $m[1] . tt($m[2]) : $x, preg_split('/(?:\r\n|\r|\n)/', $s)));
}
/** A service, product, project or article in the visitor's language. */
function tt_item(array $x): array
{
    foreach (['title', 'summary', 'excerpt', 'category', 'seo_title', 'seo_desc'] as $k) if (isset($x[$k])) $x[$k] = tt($x[$k]);
    if (isset($x['body'])) $x['body'] = own_lines($x['body']);
    return $x;
}

/** Translate a finished page: its text, and the attributes people see or hear. */
function translate_page(string $html): string
{
    try {
        $out = ''; $skip = '';
        $say = fn(string $raw) => htmlspecialchars(tt(html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8')), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $attr = function (string $tag) use ($say): string {
            if (str_starts_with($tag, '</') || !str_contains($tag, '=')) return $tag;
            if (preg_match('/^<meta (name|property)="(description|og:title|og:description|og:image:alt|twitter:title|twitter:description)"/', $tag)) return preg_replace_callback('/ content="([^"]*)"/', fn($m) => ' content="' . $say($m[1]) . '"', $tag);
            $tag = preg_replace_callback('/ (placeholder|aria-label|aria-roledescription|title|alt|data-title|data-price|data-label-mpesa|data-label-bank)="([^"]*)"/', fn($m) => " $m[1]=\"" . $say($m[2]) . '"', $tag);
            return preg_replace_callback('/ data-roles="([^"]*)"/', fn($m) => ' data-roles="' . e(json_encode(array_map(fn($r) => tt((string) $r), json_decode(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5), true) ?: []), JSON_UNESCAPED_UNICODE)) . '"', $tag);
        };
        foreach (preg_split('/(<[^>]*>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) as $p) {
            if ($p[0] === '<') {
                if ($skip !== '') { if (stripos($p, "</$skip") === 0) $skip = ''; }
                else { $p = $attr($p); if (preg_match('/^<(script|style|textarea|pre|svg)\b/i', $p, $m)) $skip = $m[1]; }
            } elseif ($skip === '' && preg_match('/^(\s*)(.*?)(\s*)$/us', $p, $m) && $m[2] !== '') $p = $m[1] . $say($m[2]) . $m[3];
            $out .= $p;
        }
        return $out;
    } catch (Throwable $x) { error_log((string) $x); return $html; }
}

/** What the page's scripts say. */
const JS_WORDS = ['Sending…', 'Your message was not sent. Check your connection, or use WhatsApp above.', 'Copied', 'Continue on WhatsApp', 'Please fill in this box.', 'Thank you', 'That was not sent. Check your connection and try again.', 'Check your phone', 'Payment received', 'Not paid', 'Still waiting',
    'I have not heard from M-Pesa yet. If you entered your PIN and got a message from M-Pesa, it went through. Do not send it again.', 'Receipt', 'shown', 'Picture', 'Preparing your card…', 'Downloaded.', 'The card could not be prepared. Check your connection and try again.'];
function js_words(): string
{
    if (lang() === 'en') return '';
    $w = []; foreach (JS_WORDS as $s) if (($t = tt($s)) !== $s) $w[$s] = $t;
    return '<script type="application/json" id="words">' . json_encode($w, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) . '</script>';
}

/** This page in another language. */
function lang_url(string $l): string
{
    [$path, $qs] = array_pad(explode('?', $_SERVER['REQUEST_URI'] ?? './', 2), 2, '');
    parse_str($qs, $q); unset($q['lang'], $q['sent']);
    return '/' . ltrim($path, '/') . '?' . http_build_query($q + ['lang' => $l]);
}
function lang_picker(): string
{
    $on = langs_on(); if (count($on) < 2 || !empty($GLOBALS['no_lang'])) return '';
    $h = '<div class="langs" role="group" aria-label="Language">';
    foreach ($on as $l) $h .= '<a href="' . e(lang_url($l)) . '" hreflang="' . $l . '" lang="' . $l . '"' . ($l === lang() ? ' aria-current="true"' : '') . ' title="' . LANGS[$l][0] . '" aria-label="' . LANGS[$l][0] . '">' . LANGS[$l][1] . '</a>';
    return "$h</div>";
}

/** Everything I wrote that visitors read, in groups. @return array<string,array{0:string,1:string[]}> */
function own_texts(): array
{
    $out = [];
    $put = function (string $key, string $label, array $texts) use (&$out) {
        $t = array_values(array_unique(array_filter(array_map(fn($s) => text_key((string) $s), $texts), fn($s) => preg_match('/\p{L}{2}/u', $s) && !in_array($s, [setting('company'), setting('name')], true)))); // names stay as they are
        if ($t) $out[$key] = [$label, $t];
    };
    $body = fn(string $s) => array_map(fn($x) => preg_replace('/^\s*(## |[-•] )/u', '', $x), lines($s)); $s = fn(string $k) => setting($k); $after = fn(string $x) => array_map(fn($y) => explode('|', $y, 2)[1] ?? '', lines($x));
    $put('main', 'Main texts', [...lines($s('roles')), $s('about_kicker'), $s('about_title'), ...$body($s('about_text')), ...lines($s('about_points')), ...$after($s('stats')), $s('work_title'), $s('work_intro'), $s('contact_title'), $s('contact_text'), $s('footer'), $s('location'), $s('phone1_label'), $s('phone2_label'), $s('seo_title'), $s('seo_desc'), $s('book_text'), ...lines($s('book_how'))]);
    $item = fn(array $x) => [$x['title'], $x['category'] ?? '', $x['summary'] ?? '', $x['price_note'] ?? '', $x['topic'] ?? '', $x['excerpt'] ?? '', ...$body($x['body']), ...$body($x['challenge'] ?? ''), ...$body($x['solution'] ?? ''), ...$after($x['results'] ?? ''), ...lines($x['quote'] ?? ''), $x['quote_by'] ?? '', $x['seo_title'], $x['seo_desc']];
    foreach (['services' => 'Service', 'products' => 'Product', 'projects' => 'Project', 'posts' => 'Article'] as $t => $l) foreach (rows("SELECT * FROM {{$t}} WHERE live=1 ORDER BY id") as $x) $put("$t:{$x['id']}", "$l: {$x['title']}", $item($x));
    $all = fn(string $t, array $cols, string $w = 'live=1') => array_merge(...array_map(fn($r) => array_merge(...array_map(fn($c) => $body((string) $r[$c]), $cols)), rows("SELECT * FROM {{$t}} WHERE $w ORDER BY id")) ?: [[]]);
    $put('resume', 'Resume', $all('experience', ['title', 'place', 'period', 'summary'])); $put('skills', 'Skills', $all('skills', ['name'], '1=1'));
    $put('testimonials', 'Testimonials', $all('testimonials', ['role', 'quote'])); $put('links', 'Links page', $all('links', ['title', 'note']));
    return $out;
}
