<?php
/** Leave this page. A pop-up is told where to go next, or, if nothing was saved, what went wrong. */
function go(string $url, bool $done = false): never
{
    if (is_popup()) {
        header('Content-Type: application/json');
        $f = $_SESSION['flash'] ?? [];
        if (!$done && $f && !array_filter($f, fn($x) => $x[0] === 'ok')) { unset($_SESSION['flash']); exit(json_encode(['problem' => implode(' ', array_column($f, 1))])); }
        exit(json_encode(['go' => $url]));
    }
    header("Location: $url");
    exit;
}

function find(array $m, int $id): ?array
{
    $w = 'id=?'; $args = [$id];
    foreach ($m['scope'] as $k => $v) { $w .= " AND `$k`=?"; $args[] = $v; }
    return row("SELECT * FROM {{$m['table']}} WHERE $w", $args);
}

/** Page a record belongs to: its own list, or its parent's page. */
function home_url(array $m, ?array $rec): string
{
    if (!isset($m['parent'])) return "?p={$m['key']}";
    $pid = (int) $rec[$m['fk']];
    $key = $m['parent'] === 'debts' ? 'debts_' . val('SELECT direction FROM {debts} WHERE id=?', [$pid]) : $m['parent'];
    return "?p=$key&a=view&id=$pid";
}

function sign_in(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    q('DELETE FROM {login_attempts} WHERE at < ?', [date('Y-m-d H:i:s', time() - 900)]);
    if (val('SELECT COUNT(*) FROM {login_attempts} WHERE ip=?', [$ip]) >= 6) return 'Too many attempts. Wait 15 minutes and try again.';
    $name = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $u = row('SELECT * FROM {users} WHERE username=?', [$name]);
    $ok = password_verify($pw, $u['password_hash'] ?? '$2y$10$QFy6KywSp6hUrKwatPgUv.KeY0fQ.7JWmj/mkoe3Qx4V1x/DFa4Ia');
    if ($u && $ok && !$u['active']) return 'This login has been switched off.';
    if (!$u || !$ok) {
        insert('login_attempts', ['ip' => $ip, 'at' => date('Y-m-d H:i:s')]);
        return 'That username and password do not match.';
    }
    q('DELETE FROM {login_attempts} WHERE ip=?', [$ip]);
    update('users', (int) $u['id'], ['last_login' => date('Y-m-d H:i:s')]);
    session_regenerate_id(true);
    $_SESSION = ['uid' => $u['id'], 'seen' => time(), 'pw' => hash('sha256', $u['password_hash'])];
    watch_device($u);
    go('?');
}

/** Read and check the posted fields. Returns [data, errors, files to delete]. */
function collect(array $fields, ?array $old, string $labelFor = ''): array
{
    $data = []; $err = []; $drop = [];
    foreach ($fields as $f => $def) {
        [$type, $label] = $def;
        $x = $def[2] ?? [];
        $raw = $_POST[$f] ?? '';
        $v = is_string($raw) ? trim(str_replace("\r\n", "\n", $raw)) : '';
        if ($type === 'images') { // several pictures, one file name a line
            $now = lines($old[$f] ?? ''); $rm = array_intersect($now, is_array($_POST["{$f}_rm"] ?? null) ? $_POST["{$f}_rm"] : []); $new = []; $up = $_FILES[$f] ?? null;
            foreach ($rm as $n) $drop[] = [$n, false];
            foreach (is_array($up['name'] ?? null) ? array_keys($up['name']) : [] as $i) {
                if ($up['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
                if (count($now) - count($rm) + count($new) >= 12) { $err[$f] = 'Up to 12 pictures. The rest were left out.'; break; }
                try { $new[] = store_upload(['name' => $up['name'][$i], 'tmp_name' => $up['tmp_name'][$i], 'error' => $up['error'][$i], 'size' => $up['size'][$i]], false); } catch (RuntimeException $e) { $err[$f] = $e->getMessage(); break; }
            }
            $data[$f] = implode("\n", [...array_diff($now, $rm), ...$new]);
            continue;
        }
        if ($type === 'image' || $type === 'pdf') {
            $cur = $old[$f] ?? '';
            if (has_file($f)) {
                try { $v = store_upload($_FILES[$f], !empty($x['private']), $type === 'pdf'); if ($cur) $drop[] = [$cur, !empty($x['private'])]; }
                catch (RuntimeException $e) { $err[$f] = $e->getMessage(); $v = $cur; }
            } elseif (!empty($_POST["{$f}_remove"])) { if ($cur) $drop[] = [$cur, !empty($x['private'])]; $v = ''; }
            else $v = $cur;
        } elseif ($type === 'checkbox') $v = $v !== '' ? 1 : 0;
        elseif ($type === 'money' || $type === 'number') {
            $n = str_replace([',', ' '], '', $v);
            if ($n === '') $n = '0';
            if (!is_numeric($n) || $n < 0 || $n > ($type === 'money' ? 999999999999 : 999999)) $err[$f] = "$label must be a number, zero or more.";
            elseif (!empty($x['req']) && $n <= 0) $err[$f] = "$label must be more than zero.";
            $v = $err[$f] ?? null ? $v : round((float) $n, 2);
        } elseif ($type === 'date' || $type === 'datetime') {
            if ($v !== '') {
                $dt = DateTimeImmutable::createFromFormat($type === 'date' ? '!Y-m-d' : '!Y-m-d\TH:i', $type === 'date' ? $v : substr($v, 0, 16));
                $bad = DateTimeImmutable::getLastErrors();
                if (!$dt || ($bad && $bad['warning_count']) || $dt->format('Y') < 1900 || $dt->format('Y') > 2200) $err[$f] = "$label is not a valid date.";
                else $v = $dt->format($type === 'date' ? 'Y-m-d' : 'Y-m-d H:i:s');
            } else $v = null;
        } elseif ($type === 'select') { if (!array_key_exists($v, options($def))) $v = (string) array_key_first(options($def)); }
        elseif ($type === 'currency') { if (!val('SELECT code FROM {currencies} WHERE code=?', [$v])) $v = base_cur(); }
        elseif ($type === 'ref') { $v = (int) $v; if (!val("SELECT id FROM {{$x['ref'][0]}} WHERE id=?", [$v])) $err[$f] = "Choose a " . strtolower($label) . '.'; }
        elseif ($type === 'link' && $v !== '') { // web address, email or phone number, told apart by its shape
            if (filter_var($v, FILTER_VALIDATE_EMAIL)) $v = "mailto:$v";
            elseif (preg_match('/^\+?[\d ()-]{7,20}$/', $v)) $v = 'tel:' . preg_replace('/[^\d+]/', '', $v);
            elseif (!preg_match('~^(https?://|mailto:|tel:)~i', $v)) $v = "https://$v";
            if (str_starts_with(strtolower($v), 'http') && (!filter_var($v, FILTER_VALIDATE_URL) || !str_contains((string) parse_url($v, PHP_URL_HOST), '.'))) $err[$f] = 'Enter a web address, an email or a phone number.';
        }
        elseif ($type === 'url' && $v !== '') { if (!preg_match('~^https?://~i', $v)) $v = "https://$v"; if (!filter_var($v, FILTER_VALIDATE_URL)) $err[$f] = "$label is not a valid link."; }
        elseif ($type === 'email' && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) $err[$f] = "$label is not a valid email address.";
        elseif ($type === 'color' && !preg_match('/^#[0-9a-f]{6}$/i', $v)) $v = '#ff014f';
        elseif ($type === 'slug') $v = $v === '' ? '' : slugify($v);
        if (!in_array($type, ['textarea', 'money', 'number', 'date', 'datetime', 'checkbox', 'ref'], true) && mb_strlen((string) $v) > 255) $err[$f] = "$label is too long (255 characters at most).";
        if (!empty($x['req']) && ($v === '' || $v === null) && !isset($err[$f])) $err[$f] = "$label is needed.";
        $data[$f] = $v;
    }
    return [$data, $err, $drop];
}

function save_record(array $m, int $id): void
{
    $old = $id ? find($m, $id) : null;
    if ($id && !$old) go("?p={$m['key']}");
    [$data, $err, $drop] = collect($m['fields'], $old);
    $key = $m['key'];

    if (isset($m['fk'])) {
        $pid = $old ? (int) $old[$m['fk']] : (int) ($_POST[$m['fk']] ?? 0);
        if (!val("SELECT id FROM {{$m['parent']}} WHERE id=?", [$pid])) go('?');
        $data[$m['fk']] = $pid;
        if ($key === 'shares' && !$err) {
            $others = (float) val('SELECT COALESCE(SUM(percent),0) FROM {shares} WHERE asset_id=? AND id<>?', [$pid, $id]);
            if ($others + $data['percent'] > 100) $err['percent'] = 'Shares cannot go over 100%. ' . (100 - $others) . '% is left.';
        }
    }
    if ($key === 'events' && !$err && $data['end_at'] && $data['end_at'] < $data['start_at']) $err['end_at'] = 'The end must be after the start.';
    if ($key === 'reminders' && !$err && $data['audience'] === 'other') {
        $by = $data['send_by'];
        if ($by === 'none') $err['send_by'] = 'Choose SMS or email, so the message can reach them.';
        if (in_array($by, ['sms', 'both'], true) && !msisdn($data['to_phone'])) $err['to_phone'] = 'Enter a Kenyan mobile number, or send it by email instead.';
        if (in_array($by, ['email', 'both'], true) && $data['to_email'] === '') $err['to_email'] = 'Their email is needed.';
        if ($old && $data['due_at'] !== $old['due_at'] && $data['due_at'] > date('Y-m-d H:i:s')) $data['done'] = 0; // a new time means send it again
    }
    if ($key === 'debts_owed' && !$err) {
        if (in_array($data['auto_remind'], ['sms', 'both'], true) && !msisdn($data['phone'])) $err['phone'] = 'SMS needs a Kenyan mobile number.';
        if (in_array($data['auto_remind'], ['email', 'both'], true) && $data['email'] === '') $err['email'] = 'Their email is needed to remind them by email.';
    }
    if ($key === 'docs' && !$err) {
        if ($data['message'] === '' && !pending_files() && !array_diff(array_column($old ? doc_files($id) : [], 'id'), (array) ($_POST['drop_file'] ?? []))) $err['message'] = 'Add a file, or write something to share.';
        if ($data['expires_on'] && $data['expires_on'] < date('Y-m-d') && $data['expires_on'] !== ($old['expires_on'] ?? '')) $err['expires_on'] = 'Choose today or a later day.';
        if (mb_strlen($data['password']) > 60) $err['password'] = 'Use 60 characters or fewer.';
        if (!$err) $data['password'] = seal($data['password']);
    }
    if ($key === 'bookings' && !$err) {
        if ($data['phone'] . $data['email'] === '') $err['phone'] = 'Add a phone number or an email.';
        if ($data['minutes'] <= 0) $data['minutes'] = 30;
        if (!$old) $data['token'] = bin2hex(random_bytes(10));
    }
    if ($key === 'links' && $data['kind'] === 'link' && $data['url'] === '' && !isset($err['url'])) $err['url'] = 'Say where this link goes.';
    if ($key === 'skills' && ($data['level'] ?? 0) > 100) $err['level'] = 'Use a level between 0 and 100.';
    if (in_array($key, PAGE_KINDS, true) && !$err) { // each page has an address of its own
        $base = $data['slug'] ?: slugify($data['title']);
        for ($s = $base, $n = 2; val("SELECT id FROM {{$key}} WHERE slug=? AND id<>?", [$s, $id]); $n++) $s = "$base-$n";
        $data['slug'] = $s;
    }
    if ($err) {
        // files stored during a failed save would be orphaned
        foreach ($m['fields'] as $f => $def) if ($def[0] === 'images') { foreach (array_diff(lines($data[$f]), lines($old[$f] ?? '')) as $n) delete_upload($n, false); $data[$f] = $old[$f] ?? ''; }
        elseif (in_array($def[0], ['image', 'pdf'], true) && $data[$f] !== ($old[$f] ?? '')) { delete_upload($data[$f], !empty($def[2]['private'])); $data[$f] = $old[$f] ?? ''; }
        http_response_code(422);
        show_form($m, $data + ($old ?? []) + ['id' => $id], $err);
        return;
    }
    if ($old) {
        if (($key === 'reminders' && $data['due_at'] !== $old['due_at']) || ($key === 'events' && ($data['start_at'] !== $old['start_at'] || $data['remind'] !== $old['remind']))) $data['notified_at'] = null;
        if ($key === 'cards') { delete_upload($old['shot'], false); $data['shot'] = ''; } // the picture used when sharing is made again
        update($m['table'], $id, $data);
    } else {
        if (isset($m['hidden']['sort'])) $data['sort'] = 1 + (int) val("SELECT COALESCE(MAX(sort),0) FROM {{$m['table']}}");
        if ($key === 'docs') $data['token'] = new_token();
        if ($key === 'cards') { // the address never changes afterwards, so printed QR codes keep working
            $base = slugify($data['name']);
            for ($s = $base, $n = 2; val('SELECT id FROM {cards} WHERE slug=?', [$s]); $n++) $s = "$base-$n";
            $data['slug'] = $s;
        }
        $id = insert($m['table'], $m['scope'] + $data);
    }
    foreach ($drop as [$f, $priv]) delete_upload($f, $priv);
    if ($key === 'docs') attach_files($id);

    if ($key === 'payments') {
        if (!$old && !empty($_POST['mirror'])) {
            $db = row('SELECT * FROM {debts} WHERE id=?', [$data['debt_id']]);
            $common = ['amount' => $data['amount'], 'currency' => $db['currency'], 'method' => $data['method']];
            $db['direction'] === 'owe'
                ? insert('expenses', $common + ['spent_on' => $data['paid_on'], 'category' => 'Debt payment', 'description' => "Paid {$db['person']}"])
                : insert('incomes', $common + ['received_on' => $data['paid_on'], 'source' => 'Debt repaid', 'description' => "Repaid by {$db['person']}"]);
        }
        settle((int) $data['debt_id']);
        if (!$old && !empty($_POST['receipt']) && ($db = row("SELECT * FROM {debts} WHERE id=? AND direction='owed'", [$data['debt_id']]))) {
            $left = debt_state($db)['balance']; $sum = money($data['amount'], $db['currency']); $bal = money(max(0, $left), $db['currency']);
            send_report(notice('debt_paid', ['amount' => $sum, 'left' => $left > 0 ? "The balance is $bal." : 'Everything is now paid.'], "paid:$id", ['name' => $db['person'], 'phone' => $db['phone'], 'email' => $db['email']], ['rows' => ['Received' => $sum, 'Balance' => $bal]], $db['auto_remind'] === 'none' ? 'auto' : $db['auto_remind']), $db['person']);
        }
    }
    flash('Saved.');
    if ($key === 'bookings' && $data['status'] === 'confirmed' && !empty($_POST['tell']) && (!$old || $data['start_at'] !== $old['start_at']) && strtotime($data['start_at']) > time()) {
        $r = row('SELECT * FROM {bookings} WHERE id=?', [$id]); $n = $old ? 'booking_moved' : 'booking_ok';
        send_report(book_tell($r, $n, "$n:$id:" . date('YmdHi', strtotime($r['start_at'])), [], notice_by($n) === 'none' ? 'auto' : null), $r['name']);
    }
    $ways = $key === 'reminders' ? $data['send_by'] : ($key === 'events' && $data['remind'] !== '0' ? $data['remind_by'] : ($key === 'debts_owed' ? $data['auto_remind'] : ''));
    if (in_array($ways, ['sms', 'both'], true) && !sms_ready()) flash('SMS is not set up yet. Add your Shanfix SMS details in Settings.', 'bad');
    if ($key === 'expenses') {
        foreach (limit_status($data['spent_on']) as $l) {
            if ($l['category'] && $l['category'] !== $data['category']) continue;
            if ($l['pct'] > 100) flash("Over your {$l['period']} limit" . ($l['category'] ? " for {$l['category']}" : '') . ': ' . money($l['spent']) . ' of ' . money($l['amount']) . '.', 'bad');
        }
    }
    if (!$old && ($_POST['back'] ?? '') === 'dashboard') go('?');
    go($m['children'] || isset($m['detail']) ? "?p=$key&a=view&id=$id" : home_url($m, $data));
}

function settle(int $debtId): void
{
    $db = row('SELECT * FROM {debts} WHERE id=?', [$debtId]);
    $s = debt_state($db);
    $new = $s['balance'] <= 0 ? 'settled' : 'open';
    if ($new !== $db['status']) { update('debts', $debtId, ['status' => $new]); if ($new === 'settled') flash('Fully paid. Marked as settled.'); }
}

function delete_record(array $m, int $id): void
{
    $r = find($m, $id);
    if (!$r) go("?p={$m['key']}");
    $back = home_url($m, $r);
    if ($m['key'] === 'docs') delete_files($id);
    q("DELETE FROM {{$m['table']}} WHERE id=?", [$id]);
    foreach ($m['fields'] as $f => $def) if (in_array($def[0], ['image', 'pdf'], true)) delete_upload($r[$f], !empty($def[2]['private']));
    foreach ($m['fields'] as $f => $def) if ($def[0] === 'images') foreach (lines($r[$f]) as $n) delete_upload($n, false);
    if ($m['key'] === 'cards') delete_upload($r['shot'], false);
    if ($m['key'] === 'payments') settle((int) $r['debt_id']);
    flash('Deleted.');
    go($back);
}

function tick_record(array $m, int $id): void
{
    $r = isset($m['tick']) ? find($m, $id) : null;
    if (!$r) go("?p={$m['key']}");
    if ($msg = toggle($m, $id)) flash($msg);
    go(($_POST['back'] ?? '') === 'dashboard' ? '?' : home_url($m, $r));
}

/** Save the order after dragging. Only for sections with a "sort" column. */
function order_records(array $m): void
{
    if (!isset($m['hidden']['sort'])) { http_response_code(404); return; }
    $n = 0;
    foreach (array_slice(is_array($_POST['ids'] ?? null) ? $_POST['ids'] : [], 0, 500) as $i) q("UPDATE {{$m['table']}} SET sort=? WHERE id=?", [++$n, (int) $i]);
    http_response_code(204);
}

function toggle_live(array $m, int $id): void
{
    if (isset($m['fields']['live'])) q("UPDATE {{$m['table']}} SET live=1-live WHERE id=?", [$id]);
    go(home_url($m, find($m, $id)) . (isset($m['detail']) && ($_POST['back'] ?? '') === 'view' ? "&a=view&id=$id" : ''));
}

/** One press to move a request or proposal along. */
function mark_lead(array $m, int $id): void
{
    $s = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
    if (!isset($m['fields']['status']) || ($m['detail'] ?? '') !== 'lead' || !find($m, $id) || !array_key_exists($s, options($m['fields']['status']))) go("?p={$m['key']}");
    update($m['table'], $id, ['status' => $s]);
    flash('Marked as ' . strtolower(options($m['fields']['status'])[$s]) . '.');
    $r = find($m, $id); $key = STATUS_NOTICES[$m['key']][$s] ?? '';
    if ($key !== '' && !empty($_POST['tell'])) {
        $ids = status_notice($m['key'], $r, $s, notice_by($key) === 'none' ? 'auto' : null);
        if ($ids) send_report($ids, $r['name'] ?: 'them');
        elseif (val('SELECT COUNT(*) FROM {outbox} WHERE origin LIKE ?', ["$key:$id:%"])) flash('They were already told, so nothing was sent again.');
        else flash('Nothing was sent. Add their phone or email first.', 'bad');
    }
    go("?p={$m['key']}&a=view&id=$id");
}

/** A new secret address. The old one stops working at once. */
function renew_link(int $id): void
{
    q('UPDATE {docs} SET token=? WHERE id=?', [new_token(), $id]);
    flash('The link is new. The old one no longer works.');
    go("?p=docs&a=view&id=$id");
}

/** Draw a card from what is typed in the form, before it is saved. */
function draw_card(int $id): void
{
    $m = module('cards'); $old = $id ? find($m, $id) : null; $c = [];
    foreach ($m['fields'] as $f => $def) $c[$f] = is_string($_POST[$f] ?? null) ? mb_substr($_POST[$f], 0, 2000) : '';
    foreach (['logo', 'photo'] as $f) $c[$f] = !empty($_POST["{$f}_new"]) ? '~' : (empty($_POST["{$f}_remove"]) ? ($old[$f] ?? '') : '');
    $u = base_url() . '/' . page_link('cards', $old['slug'] ?? slugify($c['name'] ?: 'my-card'));
    header('Content-Type: text/html; charset=utf-8');
    echo card_svg($c, 'front', $u) . card_svg($c, 'back', $u);
}

/** The picture of the front, made by the browser, shown when the card is shared in chats. */
function card_shot(int $id): void
{
    $r = row('SELECT * FROM {cards} WHERE id=?', [$id]);
    if (!$r || !has_file('shot')) { http_response_code(422); return; }
    try { $n = store_upload($_FILES['shot'], false); } catch (RuntimeException) { http_response_code(422); return; }
    delete_upload($r['shot'], false);
    update('cards', $id, ['shot' => $n]);
    http_response_code(204);
}

function upload_photos(array $m): void
{
    $fs = $_FILES['photos'] ?? null;
    $ok = 0; $bad = [];
    $str = fn(string $k) => is_string($_POST[$k] ?? null) ? mb_substr(trim($_POST[$k]), 0, 255) : '';
    $taken = DateTimeImmutable::createFromFormat('!Y-m-d', $str('taken_on')) ?: null;
    foreach (is_array($fs['name'] ?? null) ? array_keys($fs['name']) : [] as $i) {
        if ($fs['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        try {
            $n = store_upload(['tmp_name' => $fs['tmp_name'][$i], 'error' => $fs['error'][$i]], true);
            insert('gallery', ['photo' => $n, 'caption' => $str('caption'), 'album' => $str('album'), 'taken_on' => $taken?->format('Y-m-d')]);
            $ok++;
        } catch (RuntimeException $e) { $bad[] = $fs['name'][$i] . ': ' . $e->getMessage(); }
    }
    if ($ok) flash($ok === 1 ? '1 photo added.' : "$ok photos added.");
    foreach ($bad as $b) flash($b, 'bad');
    if (!$ok && !$bad) flash('Choose at least one photo.', 'bad');
    go('?p=gallery');
}

/** Split the unpaid balance into equal instalments. */
function make_plan(array $m, int $id): void
{
    $r = $m['table'] === 'debts' ? find($m, $id) : null;
    if (!$r) go('?');
    $back = "?p={$m['key']}&a=view&id=$id";
    $n = (int) ($_POST['count'] ?? 0);
    $every = in_array($_POST['every'] ?? '', ['weekly', 'monthly'], true) ? $_POST['every'] : 'monthly';
    $first = DateTimeImmutable::createFromFormat('!Y-m-d', is_string($_POST['first'] ?? null) ? $_POST['first'] : '');
    if ($n < 1 || $n > 120 || !$first) { flash('Enter 1 to 120 instalments and a first date.', 'bad'); go($back); }
    $s = debt_state($r);
    if ($s['balance'] <= 0) { flash('Nothing is left to pay.', 'bad'); go($back); }
    db()->beginTransaction();
    q('DELETE FROM {installments} WHERE debt_id=?', [$id]);
    // Payments count from the earliest instalment, so money already paid gets its own line.
    if ($s['paid'] > 0) insert('installments', ['debt_id' => $id, 'due_date' => min(date('Y-m-d'), $first->format('Y-m-d')), 'amount' => $s['paid']]);
    $cents = (int) round($s['balance'] * 100);
    $each = intdiv($cents, $n);
    for ($i = 0; $i < $n; $i++) {
        insert('installments', ['debt_id' => $id, 'due_date' => nth($first, $every, $i)->format('Y-m-d'), 'amount' => ($i === $n - 1 ? $cents - $each * ($n - 1) : $each) / 100]);
    }
    db()->commit();
    flash('Payment plan created.');
    go($back);
}

function defaults(array $m): array
{
    $r = ['id' => 0];
    foreach ($m['fields'] as $f => $def) {
        $v = $def[2]['default'] ?? ($def[0] === 'currency' ? base_cur() : '');
        $r[$f] = $v === 'today' ? date('Y-m-d') : $v;
        if (isset($_GET[$f]) && is_string($_GET[$f])) $r[$f] = $_GET[$f];
    }
    if ($m['key'] === 'letters' && ($t = letter_templates()[$_GET['tpl'] ?? ''] ?? null)) $r = $t[1] + $r;
    if ($m['key'] === 'events' && preg_match('/^\d{4}-\d\d-\d\d$/', (string) $r['start_at'])) $r['start_at'] .= ' 09:00:00';
    return $r;
}

function show_form(array $m, array $rec, array $err = []): void
{
    if ($m['key'] === 'docs' && !$err) $rec['password'] = unseal((string) $rec['password']);
    $back = !empty($rec['id']) && ($m['children'] || isset($m['detail'])) ? "?p={$m['key']}&a=view&id={$rec['id']}" : home_url($m, $rec);
    pop(form_sheet($m, $rec, $err, $back), $back);
}

/** WHERE clause for the list page and its export. */
function list_where(array $m): array
{
    $w = ['1=1']; $a = [];
    foreach ($m['scope'] as $k => $v) { $w[] = "`$k`=?"; $a[] = $v; }
    $s = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
    if ($s !== '' && $m['search']) {
        $like = '%' . addcslashes($s, '%_\\') . '%';
        $w[] = '(' . implode(' OR ', array_map(fn($c) => "`$c` LIKE ?", $m['search'])) . ')';
        foreach ($m['search'] as $_) $a[] = $like;
    }
    foreach ($m['filters'] as $f) if (is_string($_GET["f_$f"] ?? null) && $_GET["f_$f"] !== '') { $w[] = "`$f`=?"; $a[] = $_GET["f_$f"]; }
    if (isset($m['date'])) {
        $mo = month_param();
        if ($mo) { $w[] = "`{$m['date']}` BETWEEN ? AND ?"; array_push($a, "$mo-01", date('Y-m-t', strtotime("$mo-01"))); }
    }
    return [implode(' AND ', $w), $a];
}
function month_param(): string
{
    $mo = $_GET['m'] ?? date('Y-m');
    return is_string($mo) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mo) ? $mo : '';
}

function export_csv(array $m): void
{
    [$w, $a] = list_where($m);
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=\"{$m['key']}-" . date('Y-m-d') . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, array_map(fn($d) => $d[1], array_values($m['fields'])), ',', '"', '');
    foreach (rows("SELECT * FROM {{$m['table']}} WHERE $w ORDER BY {$m['order']}", $a) as $r) {
        fputcsv($o, array_map(function ($f) use ($r) {
            $v = (string) $r[$f];
            return preg_match('/^[=@\t]|^[+-](?![\d .-]+$)/', $v) ? "'$v" : $v; // stop spreadsheets running it as a formula
        }, array_keys($m['fields'])), ',', '"', '');
    }
}

function messages(bool $post, int $id): void
{
    if ($post && $id) {
        if (($_GET['a'] ?? '') === 'delete') { q('DELETE FROM {messages} WHERE id=?', [$id]); flash('Deleted.'); }
        else q('UPDATE {messages} SET is_read=1-is_read WHERE id=?', [$id]);
        go('?p=messages');
    }
    view('messages', [], 'Messages');
}

function site(bool $post): void
{
    $groups = site_fields();
    $names = array_keys($groups);
    $g = (int) ($_GET['g'] ?? -1);
    $rec = [];
    foreach (array_merge(...array_values($groups)) as $k => $_) $rec[$k] = setting($k);
    if (isset($names[$g])) {
        $fields = $groups[$names[$g]]; $err = [];
        if ($post) {
            [$data, $err, $drop] = collect($fields, $rec);
            foreach (['google_verify', 'bing_verify'] as $k) if (isset($data[$k])) { // the whole tag may be pasted
                if (preg_match('/content=["\']([^"\']+)/i', $data[$k], $c)) $data[$k] = $c[1];
                if ($data[$k] !== '' && !preg_match('/^[\w.=-]{10,100}$/', $data[$k])) $err[$k] = 'Paste the tag or the code exactly as they give it.';
            }
            if (!$err) {
                set_setting('site_saved', date('Y-m-d'));
                foreach ($data as $k => $v) set_setting($k, (string) $v);
                foreach ($drop as [$f, $p]) delete_upload($f, $p);
                flash('Website updated.');
                go('?p=site');
            }
            foreach ($fields as $k => $def) if (in_array($def[0], ['image', 'pdf'], true) && $data[$k] !== $rec[$k]) { delete_upload($data[$k], false); $data[$k] = $rec[$k]; }
            http_response_code(422);
            $rec = $data + $rec;
        }
        pop(site_sheet($g, $rec, $err), '?p=site');
        return;
    }
    view('site', compact('groups', 'rec'), 'Website content');
}

function account(bool $post, array $user): void
{
    if ($post) {
        $s = fn(string $k) => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
        if ($s('form') === 'login') {
            $new = (string) ($_POST['new'] ?? '');
            if (!password_verify((string) ($_POST['current'] ?? ''), $user['password_hash'])) flash('Your current password is not right.', 'bad');
            elseif (!preg_match('/^[\w.@-]{3,60}$/', $s('username'))) flash('Choose a username of at least 3 letters or numbers.', 'bad');
            elseif ($new !== '' && strlen($new) < 10) flash('Use a new password of at least 10 characters.', 'bad');
            elseif ($new !== ($_POST['new2'] ?? '')) flash('The two new passwords do not match.', 'bad');
            elseif (val('SELECT id FROM {users} WHERE username=? AND id<>?', [$s('username'), $user['id']])) flash('Someone already uses that username.', 'bad');
            else {
                $hash = $new !== '' ? password_hash($new, PASSWORD_DEFAULT) : $user['password_hash'];
                update('users', (int) $user['id'], ['username' => $s('username'), 'password_hash' => $hash]);
                $_SESSION['pw'] = hash('sha256', $hash);
                flash($new !== '' ? 'Login updated. Other devices have been signed out.' : 'Login updated.');
            }
        } elseif ($s('form') === 'prefs') {
            if ($s('notify_email') !== '' && !filter_var($s('notify_email'), FILTER_VALIDATE_EMAIL)) { flash('Check the email address.', 'bad'); go('?p=account#reminders'); }
            set_setting('notify_email', $s('notify_email'));
            if ($s('notify_phone') !== '' && !msisdn($s('notify_phone'))) flash('That phone cannot receive SMS reminders. Use a Kenyan mobile number.', 'bad');
            else set_setting('notify_phone', mb_substr($s('notify_phone'), 0, 30));
            set_setting('sms_open_max', (string) max(0, min(1000, (int) $s('sms_open_max'))));
            if (in_array($s('timezone'), timezone_identifiers_list(), true)) set_setting('timezone', $s('timezone'));
            set_setting('digest_hour', (string) max(0, min(23, (int) $s('digest_hour'))));
            [$data, $err, $drop] = collect(['signature' => ['image', 'Signature', ['private' => 1]]], ['signature' => setting('signature')]);
            foreach ($err as $x) flash($x, 'bad');
            set_setting('signature', $data['signature']);
            foreach ($drop as [$f, $p]) delete_upload($f, $p);
            flash('Settings saved.');
        } elseif ($s('form') === 'email') {
            if ($s('mail_from') !== '' && !filter_var($s('mail_from'), FILTER_VALIDATE_EMAIL)) { flash('Check the address emails are sent from.', 'bad'); go('?p=account#email'); }
            if ($s('smtp_host') !== '' && !preg_match('/^[a-z0-9.-]+$/i', $s('smtp_host'))) { flash('The mail server looks like mail.yourdomain.com, without https.', 'bad'); go('?p=account#email'); }
            foreach (['smtp_host', 'smtp_user', 'mail_from'] as $k) set_setting($k, $s($k));
            set_setting('smtp_port', $s('smtp_port') === '587' ? '587' : '465');
            if (($pw = (string) ($_POST['smtp_pass'] ?? '')) !== '') set_setting('smtp_pass', seal($pw));
            setting('__reload');
            if (!$s('test')) flash('Email settings saved.');
            elseif (setting('notify_email') === '') flash('Saved. Add your own email under Reminders first, so there is somewhere to send the test.', 'bad');
            else { $why = send_one(queue_msg('email', setting('notify_email'), setting('name'), 'Test from your office', 'Your email reminders are working.')); $why ? flash("Saved, but the test was not sent. $why", 'bad') : flash('Saved. A test email is on its way to you.'); }
            go('?p=account#email');
        } elseif ($s('form') === 'mpesa') {
            foreach (['pay_short' => 'The business number', 'pay_till' => 'The till number'] as $k => $l) if ($s($k) !== '' && !preg_match('/^\d{5,8}$/', $s($k))) { flash("$l has 5 to 8 digits.", 'bad'); go('?p=account'); }
            set_setting('pay_env', $s('pay_env') === 'sandbox' ? 'sandbox' : 'live'); set_setting('pay_kind', $s('pay_kind') === 'till' ? 'till' : 'paybill');
            set_setting('pay_short', $s('pay_short')); set_setting('pay_till', $s('pay_till')); set_setting('pay_key', mb_substr($s('pay_key'), 0, 190)); set_setting('pay_token', '');
            set_setting('soda_price', (string) max(1, min(10000, (int) ($s('soda_price') ?: 100))));
            foreach (['pay_secret', 'pay_pass'] as $k) if ($s($k) !== '') set_setting($k, seal($s($k)));
            setting('__reload');
            if (!$s('test')) flash('M-Pesa settings saved.');
            elseif (!mpesa_ready()) flash('Saved, but something is still missing. Fill in every box, then test again.', 'bad');
            elseif (daraja_token(true) === '') flash('Saved, but Safaricom refused the consumer key or secret.', 'bad');
            else flash('Saved. Safaricom accepted the key and secret. Send yourself one soda to test the business number and passkey.');
        } elseif ($s('form') === 'booking') {
            $t = fn(string $k, string $d) => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $s($k)) ? $s($k) : $d; $from = $t('book_from', '09:00'); $to = $t('book_to', '17:00');
            $days = array_values(array_intersect(array_keys(BOOK_DAYS), array_map('intval', is_array($_POST['days'] ?? null) ? $_POST['days'] : [])));
            if (!$days) { flash('Choose at least one day.', 'bad'); go('?p=account#booking'); }
            if ($to <= $from) { flash('The last time must be later than the first.', 'bad'); go('?p=account#booking'); }
            set_setting('book_on', $s('book_on') !== '' ? '1' : ''); set_setting('book_days', implode(',', $days)); set_setting('book_from', $from); set_setting('book_to', $to);
            foreach (['book_len' => [10, 240], 'book_gap' => [0, 120], 'book_notice' => [0, 336], 'book_ahead' => [1, 120]] as $k => [$lo, $hi]) set_setting($k, (string) max($lo, min($hi, (int) $s($k))));
            set_setting('book_how', mb_substr(implode("\n", array_slice(lines($s('book_how')), 0, 6)), 0, 500) ?: "WhatsApp call\nPhone call"); set_setting('book_text', mb_substr($s('book_text'), 0, 300));
            flash('Booking settings saved.'); go('?p=account#booking');
        } elseif ($s('form') === 'bank') {
            foreach (['bank_name', 'bank_holder', 'bank_account', 'bank_branch', 'bank_swift'] as $k) set_setting($k, mb_substr($s($k), 0, 120));
            flash('Bank details saved.');
        } elseif ($s('form') === 'sms') {
            set_setting('sms_client', mb_substr($s('sms_client'), 0, 190));
            set_setting('sms_sender', mb_substr($s('sms_sender'), 0, 11));
            if ($s('sms_key') !== '') set_setting('sms_key', seal($s('sms_key')));
            setting('__reload');
            unset($_SESSION['bal']);
            if (!$s('test')) flash('SMS settings saved.');
            else { $why = send_one(queue_msg('sms', my_phone(), setting('name'), 'Test', 'Your office SMS reminders are working.')) ?: (string) val('SELECT error FROM {outbox} ORDER BY id DESC LIMIT 1'); $why ? flash("Saved, but the test was not sent. $why", 'bad') : flash('Saved. A test SMS is on its way to ' . my_phone() . '.'); }
            go('?p=account#sms');
        } elseif ($s('form') === 'money') {
            $bad = false;
            foreach (is_array($_POST['rate'] ?? null) ? $_POST['rate'] : [] as $c => $r) if (is_numeric($r) && $r > 0) q('UPDATE {currencies} SET rate=? WHERE code=?', [$r, $c]); else $bad = true;
            $n = strtoupper($s('new_code'));
            if ($n !== '') { if (preg_match('/^[A-Z]{3}$/', $n) && (float) $s('new_rate') > 0) q('INSERT INTO {currencies} VALUES (?,?) ON DUPLICATE KEY UPDATE rate=VALUES(rate)', [$n, (float) $s('new_rate')]); else $bad = true; }
            if (val('SELECT code FROM {currencies} WHERE code=?', [$s('currency')])) {
                $old = rate($s('currency'));
                if ($s('currency') !== base_cur() && $old > 0) { // keep every rate meaning the same thing
                    q('UPDATE {currencies} SET rate=1 WHERE code=?', [base_cur()]);
                    q('UPDATE {currencies} SET rate=rate/?', [$old]);
                    q('UPDATE {limits} SET amount=amount/?', [$old]);
                    flash('Main currency changed. Exchange rates and spending limits were converted.');
                }
                set_setting('currency', $s('currency'));
            }
            $bad ? flash('Each rate must be a number above zero, and a currency code has 3 letters.', 'bad') : flash('Currencies saved.');
        }
        go('?p=account');
    }
    if (($_GET['a'] ?? '') === 'edit' && ($h = settings_sheet(is_string($_GET['s'] ?? null) ? $_GET['s'] : '', $user))) { pop($h, '?p=account'); return; }
    view('account', compact('user'), 'Settings');
}

/** SMS and email page: send now, send again, or send a payment reminder. */
function outbox(bool $post, string $a, int $id): void
{
    $s = fn(string $k) => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
    if (!$post) { if ($a === 'new') pop(message_sheet($_GET), '?p=outbox'); else view('outbox', [], 'SMS and email'); return; }
    if ($a === 'retry' && $id) {
        if (q("UPDATE {outbox} SET status='queued', attempts=0, error='' WHERE id=? AND status='failed'", [$id])->rowCount()) send_report([$id], (string) (val('SELECT IF(to_name<>\'\',to_name,to_addr) FROM {outbox} WHERE id=?', [$id])));
        go('?p=outbox');
    }
    if ($a === 'debt' && $id && sees('money') && ($r = row("SELECT * FROM {debts} WHERE id=? AND direction='owed'", [$id]))) {
        $by = $s('by') === 'email' ? 'email' : 'sms';
        $ids = debt_notice($r, debt_state($r), $by, "debtnow:$id:" . date('YmdHis'));
        $ids ? send_report($ids, $r['person']) : flash('Add their ' . ($by === 'sms' ? 'phone number' : 'email') . ' first.', 'bad');
        go("?p=debts_owed&a=view&id=$id");
    }
    if ($a === 'send') {
        $by = in_array($s('by'), ['sms', 'email', 'both'], true) ? $s('by') : 'sms';
        $why = $s('message') === '' ? 'Write the message first.' : '';
        if ($by !== 'email' && !msisdn($s('to_phone'))) $why = 'Enter a Kenyan mobile number to send an SMS.';
        if ($by !== 'sms' && !filter_var($s('to_email'), FILTER_VALIDATE_EMAIL)) $why = 'Enter a valid email address.';
        if ($why) { http_response_code(422); pop(message_sheet($_POST, $why), '?p=outbox'); return; }
        send_report(tell_them($by, ['name' => $s('to_name'), 'phone' => $s('to_phone'), 'email' => $s('to_email')], $s('subject') ?: 'Message from ' . setting('name'), for_person($s('message'), $s('to_name')), null), $s('to_name') ?: ($by === 'email' ? $s('to_email') : $s('to_phone')));
        go('?p=outbox', true); // the message is in the list now, so the form must not invite sending it twice
    }
    go('?p=outbox');
}

/** SMS units left, remembered for five minutes. */
function sms_balance(): string
{
    if (!sms_ready()) return '–';
    if (($_SESSION['bal'][0] ?? 0) > time() - 300) return $_SESSION['bal'][1];
    $j = sms_api('balance.php');
    $t = $j['success'] ? number_format((float) ($j['sms_units'] ?? 0)) . ' units' : 'Unavailable';
    if ($j['success']) $_SESSION['bal'] = [time(), $t];
    return $t;
}
