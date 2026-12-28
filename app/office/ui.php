<?php
function view(string $name, array $vars = [], string $title = ''): void
{
    extract($vars);
    ob_start();
    require __DIR__ . "/$name.php";
    $content = ob_get_clean();
    if ($name === 'login') { echo $content; return; }
    require __DIR__ . '/layout.php';
}

function post_button(string $url, string $label, string $icon = '', string $cls = 'btn', string $confirm = '', array $extra = []): string
{
    if (str_contains($url, 'a=delete') && !($GLOBALS['me']['owner'] ?? 1) && !$GLOBALS['me']['can_delete']) return '';
    $h = '<form method="post" class="inline" action="' . e($url) . '"' . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . csrf_field();
    foreach ($extra as $k => $v) $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    $only = str_contains($cls, 'icon-only');
    return $h . '<button class="' . e($cls) . '"' . ($only ? ' aria-label="' . e($label) . '" title="' . e($label) . '"' : '') . '>' . ($icon ? icon($icon) : '') . ($only ? '' : e($label)) . '</button></form>';
}

function tick_button(string $module, array $r, string $back = ''): string
{
    $done = !empty($r['done']);
    return '<form method="post" class="inline" action="?p=' . e($module) . '&amp;a=tick&amp;id=' . $r['id'] . '">' . csrf_field() . '<input type="hidden" name="back" value="' . e($back) . '">'
        . '<button class="tick' . ($done ? ' on' : '') . '" aria-label="' . ($done ? 'Mark as not done: ' : 'Mark as done: ') . e($r['title']) . '">' . icon('check') . '</button></form>';
}

function img_src(string $file, bool $private): string { return $private ? "file.php?f=$file" : "../uploads/$file"; }

function badge(string $text, string $tone = ''): string { return '<span class="badge ' . e($tone) . '">' . e($text) . '</span>'; }

/** Icon tile beside a page title. */
function head_tile(): string
{
    $p = is_string($_GET['p'] ?? null) ? $_GET['p'] : 'dashboard';
    $m = modules()[$p] ?? null;
    $i = $m['icon'] ?? ['calendar' => 'calendar-days', 'messages' => 'inbox', 'outbox' => 'send', 'notices' => 'bell', 'site' => 'globe', 'seo' => 'search', 'account' => 'settings', 'visitors' => 'chart-column', 'reports' => 'file-text', 'languages' => 'languages', 'staff' => 'users'][$p] ?? 'receipt';
    return '<span class="tile big">' . icon($i) . '</span>';
}

/** Coloured initials for a person. The same name always gets the same colour. */
function avatar(string $name): string
{
    preg_match_all('/(?<=^|\s)\S/u', trim($name), $x);
    return '<span class="ava c' . (crc32($name) % 8 + 1) . '" aria-hidden="true">' . e(mb_strtoupper(implode('', array_slice($x[0], 0, 2)))) . '</span>';
}

/** A word with a colour dot. Colour is fixed by its place in the list of choices. */
function chip(string $label, int $slot): string { return '<span class="chip"><i class="c' . $slot . '"></i>' . e($label) . '</span>'; }

function tone(string $v): string
{
    return ['settled' => 'good', 'paid' => 'good', 'sent' => 'good', 'reached' => 'good', 'achieved' => 'good', 'overdue' => 'bad', 'high' => 'bad', 'part paid' => 'warn', 'new' => 'warn', 'pending' => 'warn', 'won' => 'good', 'accepted' => 'good', 'failed' => 'bad', 'in' => 'good'][$v] ?? '';
}

/** Table cell for one field. */
function cell(array $m, string $f, array $r): string
{
    $def = $m['fields'][$f];
    $v = $r[$f];
    switch ($def[0]) {
        case 'money': if ($f === 'price' && (float) $v <= 0) return '<span class="muted">Ask</span>'; return '<span class="num">' . e(money($v, $r['currency'] ?? parent_currency($m, $r))) . '</span>';
        case 'number': return '<span class="num">' . (float) $v . '</span>';
        case 'date': return e(d($v)) ?: '<span class="muted">–</span>';
        case 'datetime': return e(d($v, 'j M Y, H:i'));
        case 'checkbox': return $v ? badge('Yes', 'good') : badge('No');
        case 'image': return $v ? '<img class="thumb" loading="lazy" alt="" src="' . e(img_src($v, !empty($def[2]['private']))) . '">' : '<span class="thumb empty">' . icon('images') . '</span>';
        case 'ref': return e(val("SELECT `{$def[2]['ref'][1]}` FROM {{$def[2]['ref'][0]}} WHERE id=?", [$v]));
        case 'select':
            $l = options($def)[$v] ?? $v;
            if ($f === 'category' && $m['key'] === 'expenses') return chip($l, CAT_SLOT[$v] ?? 0);
            if (in_array($f, ['category', 'source', 'area', 'relationship'], true)) return $v === '' ? e($l) : chip($l, array_search($v, array_keys(options($def)), true) % 8 + 1);
            return in_array($f, ['status', 'priority', 'kind'], true) ? badge($l, tone($v)) : e($f === 'repeats' && $v === 'none' ? '' : $l);
        case 'tel': return $v ? '<a href="' . e(wa($v)) . '" target="_blank" rel="noopener">' . e($v) . '</a>' : '';
        default: return e(mb_strimwidth((string) $v, 0, 90, '…'));
    }
}

function parent_currency(array $m, array $r): ?string
{
    if (!in_array($m['parent'] ?? '', ['debts', 'savings'], true)) return null;
    return val("SELECT currency FROM {{$m['parent']}} WHERE id=?", [$r[$m['fk']]]);
}

function meter(float $pct, bool $limit = false): string
{
    $tone = $limit ? ($pct > 100 ? 'bad' : ($pct >= 80 ? 'warn' : '')) : ($pct >= 100 ? 'good' : '');
    return '<div class="meter ' . $tone . '" role="img" aria-label="' . round($pct) . '%"><span style="width:' . min(100, max(0, round($pct, 1))) . '%"></span></div>';
}

/** A box to choose or drop files on. */
function drop_zone(string $name, string $id, string $accept, string $attrs, string $text, string $hint = ''): string
{
    return '<div class="zone wide">' . icon('upload') . '<b>' . e($text) . '</b>' . ($hint ? '<small>' . e($hint) . '</small>' : '') . "<input type=\"file\" id=\"$id\" name=\"$name\" accept=\"$accept\"$attrs data-preview aria-label=\"" . e($text) . '"></div>';
}

/** Short lists become buttons, and lists where every choice has a picture become tiles. */
function pick_field(string $f, array $def, $v, string $note, string $wide): string
{
    $o = options($def);
    $pics = !array_filter($o, fn($l) => !isset(CHOICE_ICONS[$l]));
    $tiles = $pics && count($o) > 5;
    if (!$tiles && (count($o) > 5 || mb_strlen(implode('', $o)) > 70)) return '';
    if (!array_key_exists((string) $v, $o)) $v = array_key_first($o);
    $extra = trim(str_replace('class="wide"', '', $wide));
    $h = '<fieldset class="pick' . ($tiles ? ' tiles wide' : (count($o) > 3 || mb_strlen(implode('', $o)) > 24 ? ' wide' : '')) . '" ' . $extra . '><legend>' . e($def[1]) . '</legend><div>';
    $i = 0;
    foreach ($o as $k => $l) {
        $slot = $f === 'category' && isset(CAT_SLOT[$l]) ? CAT_SLOT[$l] : $i % 8 + 1; $i++;
        $h .= '<label class="opt c' . $slot . '"><input type="radio" name="' . $f . '" value="' . e($k) . '"' . ((string) $k === (string) $v ? ' checked' : '') . '>' . ($pics ? icon(CHOICE_ICONS[$l]) : '') . '<span>' . e($l) . '</span></label>';
    }
    return "$h</div>$note</fieldset>";
}

/** Suggestions from everyone you have saved; choosing one fills in their phone and email. */
function people_list(): string
{
    $all = [];
    $from = array_filter(['SELECT to_name n, to_phone p, to_email m FROM {reminders}' => 'plan', 'SELECT name, phone, email FROM {bookings}' => 'plan', 'SELECT person, phone, email FROM {debts}' => 'money', 'SELECT name, phone, email FROM {family}' => 'life', "SELECT name, phone, '' FROM {beneficiaries}" => 'life'], fn($x) => sees($x));
    if (!$from) return '<datalist id="people"></datalist>';
    foreach (q(implode(' UNION ', array_keys($from)))->fetchAll(PDO::FETCH_NUM) as [$n, $p, $m]) { $r = compact('n', 'p', 'm'); if ($r['n'] !== '' && $r['p'] . $r['m'] !== '') foreach (['p', 'm'] as $k) if ($r[$k] !== '') $all[$r['n']][$k] ??= $r[$k]; }
    ksort($all);
    $h = '<datalist id="people">';
    foreach ($all as $n => $c) $h .= '<option value="' . e($n) . '" data-phone="' . e($c['p'] ?? '') . '" data-email="' . e($c['m'] ?? '') . '"></option>';
    return $h . '</datalist>';
}

function field(string $f, array $def, $v, string $err = ''): string
{
    [$type, $label] = $def;
    $x = $def[2] ?? [];
    $req = !empty($x['req']) ? ' required' : '';
    $aria = $err ? ' aria-invalid="true" aria-describedby="err-' . $f . '"' : '';
    $n = 'name="' . $f . '"' . $aria;
    $note = ($err ? '<small class="err" id="err-' . $f . '">' . e($err) . '</small>' : '') . (isset($x['hint']) ? '<small>' . e($x['hint']) . '</small>' : '');
    $wide = in_array($type, ['textarea', 'image', 'pdf'], true) ? ' class="wide"' : '';
    $when = isset($x['when']) ? ' data-when="' . e($x['when']) . '"' : '';
    $wide .= $when;
    if (!empty($x['sms'])) $n .= ' data-sms';
    if (!empty($x['count'])) $n .= ' data-count="' . $x['count'] . '"';
    if (!empty($x['suggest'])) { // names already used, offered while typing
        $n .= ' list="dl-' . $f . '" autocomplete="off"'; $note .= '<datalist id="dl-' . $f . '">';
        foreach (rows("SELECT DISTINCT `$f` v FROM {{$x['suggest']}} WHERE `$f`<>'' ORDER BY `$f`") as $o) $note .= '<option value="' . e($o['v']) . '"></option>';
        $note .= '</datalist>';
    }
    if (!empty($x['people'])) { $n .= ' list="people" data-people autocomplete="off"'; $note .= people_list(); }
    if ($type === 'checkbox') return "<label class=\"check\"$when><input type=\"checkbox\" $n value=\"1\"" . ($v ? ' checked' : '') . '> <span>' . e($label) . '</span></label>';
    if ($type === 'select' && ($pick = pick_field($f, $def, $v, $note, $wide))) return $pick;
    if ($type === 'images') {
        $h = '<div class="wide file"><label for="f-' . $f . '">' . e($label) . '</label>';
        if ($now = lines((string) $v)) { $h .= '<div class="pics-now">'; foreach ($now as $i => $p) $h .= '<label><img src="' . e(img_src($p, false)) . '" alt="Picture ' . ($i + 1) . '"><input type="checkbox" name="' . $f . '_rm[]" value="' . e($p) . '"><span>Remove</span></label>'; $h .= '</div>'; }
        return $h . drop_zone($f . '[]', "f-$f", 'image/jpeg,image/png,image/webp', ' multiple' . $aria, $now ? 'Add more pictures' : 'Choose pictures, or drop them here', 'Up to 12 in all') . $note . '</div>';
    }
    if ($type === 'image' || $type === 'pdf') {
        $h = "<div class=\"wide file\"$when><label for=\"f-$f\">" . e($label) . '</label>';
        if ($v) {
            $src = e(img_src($v, !empty($x['private'])));
            $h .= '<div class="file-now">' . (str_ends_with($v, '.pdf') ? "<a class=\"btn\" target=\"_blank\" href=\"$src\">" . icon('file-text') . 'Open current file</a>' : "<img src=\"$src\" alt=\"Current image\">")
                . "<label class=\"check\"><input type=\"checkbox\" name=\"{$f}_remove\" value=\"1\"> <span>Remove</span></label></div>";
        }
        return $h . drop_zone($f, "f-$f", 'image/jpeg,image/png,image/webp' . ($type === 'pdf' ? ',application/pdf' : ''), $aria . ($v ? '' : $req), $v ? 'Choose another to replace it' : ($type === 'pdf' ? 'Choose a file, or drop it here' : 'Choose a picture, or drop it here')) . "$note</div>";
    }
    $h = "<label$wide><span>" . e($label) . ($req ? '' : '') . '</span>';
    if ($type === 'textarea') $h .= "<textarea $n rows=\"" . ($x['rows'] ?? 5) . "\"$req>" . e($v) . '</textarea>';
    elseif (in_array($type, ['select', 'currency', 'ref'], true)) {
        $opts = match ($type) { 'select' => options($def), 'currency' => array_column(rows('SELECT code FROM {currencies} ORDER BY code'), 'code', 'code'), 'ref' => ['' => 'Choose…'] + array_column(rows("SELECT id, `{$x['ref'][1]}` n FROM {{$x['ref'][0]}} ORDER BY n"), 'n', 'id') };
        $h .= "<select $n$req>";
        foreach ($opts as $k => $l) $h .= '<option value="' . e($k) . '"' . ((string) $k === (string) $v ? ' selected' : '') . '>' . e($l) . '</option>';
        $h .= '</select>';
    } else {
        if (!empty($x['range'])) return $h . '<span class="slide"><input type="range" min="0" max="100" step="5" ' . $n . ' value="' . (int) $v . '"><output>' . (int) $v . '</output></span>' . $note . '</label>';
        $t = ['date' => 'date', 'datetime' => 'datetime-local', 'email' => 'email', 'tel' => 'tel', 'color' => 'color'][$type] ?? 'text';
        if ($type === 'datetime' && $v) $v = date('Y-m-d\TH:i', strtotime($v));
        if (in_array($type, ['money', 'number'], true)) { $n .= ' inputmode="decimal"'; $v = is_numeric($v) ? ((float) $v == 0 ? '' : (string) (float) $v) : $v; }
        $h .= "<input type=\"$t\" $n value=\"" . e($v) . "\"$req" . (in_array($type, ['text', 'tel', 'email', 'url'], true) ? ' maxlength="255"' : '') . '>';
    }
    return $h . $note . '</label>';
}
