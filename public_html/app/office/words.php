<?php
/** Translating my own words for the website. */
function lang_done(array $texts, string $l): int { return count(array_filter($texts, fn($t) => tt_find($t, $l) !== null)); }

function languages(bool $post, string $a): void
{
    $l = is_string($_GET['l'] ?? null) && isset(LANGS[$_GET['l']]) && $_GET['l'] !== 'en' ? $_GET['l'] : ''; $all = own_texts(); $g = is_string($_GET['g'] ?? null) ? $_GET['g'] : '';
    if ($post && $a === 'switch' && $l) {
        $off = array_filter(explode(',', setting('lang_off')));
        set_setting('lang_off', implode(',', in_array($l, $off, true) ? array_diff($off, [$l]) : [...$off, $l])); flash(in_array($l, $off, true) ? 'Visitors can choose ' . LANG_NAME[$l] . ' now.' : LANG_NAME[$l] . ' is off.'); go('?p=languages');
    }
    if (!$l || !isset($all[$g])) { if ($post) go('?p=languages'); view('languages', compact('all'), 'Languages'); return; }
    if ($post && $a === 'save') {
        $in = is_array($_POST['t'] ?? null) ? $_POST['t'] : [];
        foreach ($all[$g][1] as $t) {
            $h = md5($t); if (!is_string($in[$h] ?? null)) continue;
            $x = mb_substr(text_key($in[$h]), 0, 8000);
            if ($x === '' || $x === tt_find($t, $l, false)) q('DELETE FROM {translations} WHERE lang=? AND hash=?', [$l, $h]); // the built-in one, or English
            else q('INSERT INTO {translations} (lang,hash,src,txt) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE txt=VALUES(txt)', [$l, $h, $t, $x]);
        }
        flash('Translation saved.'); go('?p=languages');
    }
    $body = '';
    foreach ($all[$g][1] as $t) $body .= '<label class="wide"><span>' . e($t) . '</span><textarea name="t[' . md5($t) . ']" lang="' . $l . '"' . ($l === 'ar' ? ' dir="rtl"' : '') . ' rows="' . max(1, min(6, (int) ceil(mb_strlen($t) / 70))) . '">' . e(tt_find($t, $l) ?? '') . '</textarea></label>';
    pop(sheet('languages', 'languages', $all[$g][0] . ', in ' . LANG_NAME[$l], "?p=languages&a=save&l=$l&g=" . rawurlencode($g), $body, 'Save', '?p=languages'), '?p=languages');
}
const LANG_NAME = ['sw' => 'Swahili', 'ar' => 'Arabic'];
