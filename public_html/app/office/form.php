<?php
/** Builds the pop-up for any section in modules.php. */
function form_sheet(array $m, array $rec, array $err, string $back): string
{
    $key = $m['key']; $new = !$rec['id'];
    $fields = $m['fields']; $more = LOOKS[$key][3] ?? []; $sets = shortcuts($m, $rec);
    if ($key === 'goal_steps' && $new) unset($fields['done']);
    if (in_array($key, ['reminders', 'tasks'], true) && $new) unset($fields['done']);
    if (in_array($key, AMOUNT_FIRST, true)) $fields = ['amount' => $fields['amount']] + $fields;
    $hero = '';
    foreach ($fields as $f => $d) if ($d[0] === 'money') { $hero = $f; break; }
    $body = $err ? note('circle-alert', 'Please fix the fields marked below.', 'bad') : context_note($m, $rec);
    if ($key === 'docs') $body .= files_field((int) $rec['id']);
    if (isset($m['fk'])) $body .= '<input type="hidden" name="' . $m['fk'] . '" value="' . (int) $rec[$m['fk']] . '">';
    $rest = ''; $open = false;
    foreach ($fields as $f => $def) {
        if ($f === 'currency' && $hero) continue; // shown inside the amount box
        $h = $f === $hero ? amount_field($m, $f, $def, $rec, $err[$f] ?? '') : field($f, $def, $rec[$f] ?? '', $err[$f] ?? '');
        if (isset($sets[$f])) $h = '<div class="with-sets' . ($f === $hero ? ' wide' : '') . '">' . $h . quick($f, $sets[$f]) . '</div>';
        if (in_array($f, $more, true)) { $rest .= $h; $open = $open || isset($err[$f]) || (!$new && !in_array((string) ($rec[$f] ?? ''), ['', '0', '0.00', 'none', 'open', 'active'], true)); }
        else $body .= $h;
    }
    if ($key === 'payments' && $new) $body .= '<label class="check wide"><input type="checkbox" name="mirror" value="1" checked> <span>Also add to ' . (val('SELECT direction FROM {debts} WHERE id=?', [$rec['debt_id']]) === 'owe' ? 'Spending' : 'Income') . '</span></label>';
    if ($key === 'payments' && $new && ($dt = row("SELECT * FROM {debts} WHERE id=? AND direction='owed'", [$rec['debt_id']])) && $dt['phone'] . $dt['email'] !== '') $body .= '<label class="check wide"><input type="checkbox" name="receipt" value="1"' . ($dt['auto_remind'] !== 'none' ? ' checked' : '') . '> <span>Tell ' . e($dt['person']) . ' that you received it</span></label>';
    if ($key === 'bookings') $body .= '<label class="check wide"><input type="checkbox" name="tell" value="1" checked> <span>' . ($new ? 'Tell them about this call' : 'If you change the time, tell them') . '</span></label>';
    if ($rest) $body .= '<details class="more-f wide"' . ($open ? ' open' : '') . '><summary>' . icon('chevron-down') . 'More details</summary><div class="form">' . $rest . '</div></details>';
    if ($key === 'cards') $body = '<div class="wide live" data-live="?p=cards&amp;a=draw' . ($new ? '' : "&amp;id={$rec['id']}") . '" aria-hidden="true"></div>' . $body;
    $icon = $m['icon'] ?? ['savings_entries' => 'piggy-bank', 'payments' => 'hand-coins', 'installments' => 'calendar-days', 'goal_steps' => 'flag', 'shares' => 'users'][$key] ?? 'pencil';
    $title = $new ? ['debts_owed' => 'Someone owes me', 'debts_owe' => 'A debt I owe', 'family' => 'Add to the family', 'expenses' => 'Add spending', 'docs' => 'Share documents', 'incomes' => 'Add income'][$key] ?? 'New ' . $m['one'] : 'Edit ' . $m['one'];
    return sheet($key, $icon, $title, "?p=$key&a=save" . ($new ? '' : "&id={$rec['id']}"), $body, $new ? ($key === 'docs' ? 'Create link' : 'Save') : 'Save changes', $back);
}

/** Files of a share: those already there, those just uploaded, and a place to add more. */
function files_field(int $id): string
{
    $h = '<div class="wide up" data-upload="?p=docs&amp;a=chunk" data-types="' . e(json_encode(file_types())) . '"><div class="zone">' . icon('upload') . '<b>Choose files, or drop them here</b><small>Any type, up to 1 GB each</small><input type="file" multiple aria-label="Choose files to share"></div><ul class="up-list">';
    $line = fn(string $n, float $s, string $in, bool $old) => '<li' . ($old ? ' data-old' : '') . '><span class="ft ' . file_look($n)[0] . '">' . icon(file_look($n)[1]) . '</span><span class="un"><b>' . e($n) . '</b><small>' . file_size_text($s) . '</small></span>' . $in . '<button type="button" class="btn icon-only" data-unfile aria-label="Remove ' . e($n) . '">' . icon('x') . '</button></li>';
    $gone = (array) ($_POST['drop_file'] ?? []);
    foreach ($id ? doc_files($id) : [] as $f) $h .= in_array((string) $f['id'], $gone, true) ? '<input type="hidden" name="drop_file[]" value="' . $f['id'] . '">' : $line($f['name'], $f['size'], '<input type="hidden" data-id value="' . $f['id'] . '">', true);
    foreach (pending_files() as [$u, $n, $s]) $h .= $line($n, $s, '<input type="hidden" name="up[]" value="' . $u . '"><input type="hidden" name="upn[]" value="' . e($n) . '">', false);
    return "$h</ul></div>";
}

/** The big amount box, with its currency inside. */
function amount_field(array $m, string $f, array $def, array $rec, string $err): string
{
    $v = $rec[$f] ?? ''; $v = is_numeric($v) ? ((float) $v == 0 ? '' : (string) (float) $v) : $v;
    if (isset($m['fields']['currency'])) {
        $c = '<select name="currency" aria-label="Currency">';
        foreach (array_column(rows('SELECT code FROM {currencies} ORDER BY code'), 'code') as $k) $c .= '<option' . ($k === ($rec['currency'] ?: base_cur()) ? ' selected' : '') . '>' . e($k) . '</option>';
        $c .= '</select>';
    } else $c = '<b>' . e(parent_currency($m, $rec) ?? base_cur()) . '</b>';
    return '<div class="wide hero"><label for="f-' . $f . '">' . e($def[1]) . "</label><div>$c<input id=\"f-$f\" name=\"$f\" inputmode=\"decimal\" autocomplete=\"off\" placeholder=\"0\" value=\"" . e($v) . '"' . (!empty($def[2]['req']) ? ' required' : '') . ($err ? ' aria-invalid="true"' : '') . '></div>' . ($err ? '<small class="err">' . e($err) . '</small>' : '') . '</div>';
}

function plan_sheet(array $m, array $rec): string
{
    $s = debt_state($rec);
    $body = note('hand-coins', '<b>' . e(money($s['balance'], $rec['currency'])) . '</b> to be paid by ' . ($rec['direction'] === 'owe' ? 'you to ' : '') . e($rec['person']))
        . '<div class="with-sets"><label><span>Instalments</span><input name="count" type="number" min="1" max="120" required value="3"></label>' . quick('count', ['3' => '3', '6' => '6', '12' => '12']) . '</div>'
        . field('every', ['select', 'Paid every', ['options' => ['monthly' => 'Month', 'weekly' => 'Week']]], 'monthly')
        . '<label><span>First payment</span><input type="date" name="first" required value="' . date('Y-m-d', strtotime('+1 month')) . '"></label>'
        . ($s['plan'] ? note('circle-alert', 'This replaces the current plan. Payments already recorded are kept.') : '');
    return sheet('plan', 'calendar-days', 'Payment plan', "?p={$m['key']}&a=plan&id={$rec['id']}", $body, 'Create plan', "?p={$m['key']}&a=view&id={$rec['id']}");
}

function photos_sheet(): string
{
    $body = drop_zone('photos[]', 'f-photos', 'image/jpeg,image/png,image/webp', ' multiple required', 'Choose photos, or drop them here', 'Up to ' . (int) ini_get('max_file_uploads') . ' at a time, ' . (int) ini_get('upload_max_filesize') . ' MB each')
        . '<label><span>Album</span><input name="album" list="albums" maxlength="255"></label><label><span>Date taken</span><input type="date" name="taken_on"></label><label class="wide"><span>Caption</span><input name="caption" maxlength="255"></label><datalist id="albums">';
    foreach (rows("SELECT DISTINCT album FROM {gallery} WHERE album<>'' ORDER BY album") as $r) $body .= '<option value="' . e($r['album']) . '"></option>';
    return sheet('gallery', 'images', 'Add photos', '?p=gallery&a=upload', $body . '</datalist>', 'Upload', '?p=gallery');
}

function message_sheet(array $old, string $problem = ''): string
{
    $v = fn(string $k) => is_string($old[$k] ?? null) ? $old[$k] : '';
    $body = ($problem ? note('circle-alert', e($problem), 'bad') : (sms_ready() ? '' : note('circle-alert', 'SMS is not set up yet. Add your Shanfix SMS details in Settings.', 'bad')))
        . field('by', ['select', 'Send it by', ['options' => ['sms' => 'SMS', 'email' => 'Email', 'both' => 'SMS and email']]], $v('by'))
        . field('to_name', ['text', 'Name', ['people' => 1]], $v('to_name'))
        . field('to_phone', ['tel', 'Phone', ['when' => 'by=sms,both', 'hint' => 'A Kenyan mobile number']], $v('to_phone')) . field('to_email', ['email', 'Email', ['when' => 'by=email,both']], $v('to_email'))
        . field('subject', ['text', 'Email subject', ['when' => 'by=email,both']], $v('subject'))
        . field('message', ['textarea', 'Message', ['rows' => 5, 'req' => 1, 'sms' => 1, 'hint' => '{name} becomes their first name']], $v('message'));
    return sheet('outbox', 'send', 'Send a message', '?p=outbox&a=send', $body, 'Send now', '?p=outbox');
}

function site_sheet(int $g, array $rec, array $err): string
{
    $names = array_keys(site_fields()); $body = $err ? note('circle-alert', 'Please fix the fields marked below.', 'bad') : '';
    foreach (site_fields()[$names[$g]] as $f => $def) $body .= field($f, $def, $rec[$f], $err[$f] ?? '');
    return sheet('site', SITE_ICONS[$g] ?? 'globe', $names[$g], "?p=site&g=$g", $body, 'Save website', '?p=site');
}
const SITE_ICONS = ['user', 'phone', 'quote', 'globe', 'file-text', 'palette', 'search'];

function settings_sheet(string $s, array $user): ?string
{
    $in = '<input type="hidden" name="form" value="' . e($s) . '">';
    $saved = fn(string $k) => setting($k) ? 'Saved. Type to replace it' : '';
    $test = fn(string $l) => '<button class="btn" name="test" value="1">' . icon('send') . $l . '</button>';
    $cur = rows('SELECT * FROM {currencies} ORDER BY code');
    [$icon, $title, $body, $extra] = match ($s) {
        'prefs' => ['bell', 'Reminders and letters',
            field('notify_email', ['email', 'My email for reminders', ['hint' => 'Private. Not shown on the website.']], setting('notify_email')) . field('notify_phone', ['tel', 'My phone for SMS reminders', ['hint' => 'A Kenyan mobile number']], my_phone())
            . '<label><span>Time zone</span><select name="timezone">' . implode('', array_map(fn($z) => '<option' . ($z === setting('timezone') ? ' selected' : '') . ">$z</option>", timezone_identifiers_list())) . '</select></label>'
            . '<label><span>Morning summary at (hour, 0–23)</span><input type="number" min="0" max="23" name="digest_hour" value="' . e(setting('digest_hour')) . '"></label>'
            . '<label><span>Most automatic SMS to visitors in a day</span><input type="number" min="0" max="1000" name="sms_open_max" value="' . e(setting('sms_open_max', '30')) . '"><small>Protects your SMS units if someone abuses a form</small></label>'
            . field('signature', ['image', 'Signature for letters', ['private' => 1, 'hint' => 'A PNG with a transparent background works best']], setting('signature')), ''],
        'email' => ['mail', 'Email', note('mail', 'Use a mailbox from cPanel, <b>Email Accounts</b>, so your messages reach the inbox and not spam.')
            . '<label><span>Mail server</span><input name="smtp_host" value="' . e(setting('smtp_host')) . '" placeholder="mail.yourdomain.com" autocapitalize="none"><small>Leave empty to use the hosting server’s basic mail</small></label>'
            . field('smtp_port', ['select', 'Port', ['options' => ['465' => '465 (SSL)', '587' => '587 (TLS)']]], setting('smtp_port', '465'))
            . '<label><span>Mailbox username</span><input name="smtp_user" value="' . e(setting('smtp_user')) . '" placeholder="you@yourdomain.com" autocomplete="off" autocapitalize="none"></label><label><span>Mailbox password</span><input type="password" name="smtp_pass" autocomplete="new-password" placeholder="' . $saved('smtp_pass') . '"></label>'
            . '<label class="wide"><span>Send emails from</span><input type="email" name="mail_from" value="' . e(setting('mail_from')) . '"><small>Usually the same address as the mailbox</small></label>', $test('Save and test')],
        'sms' => ['smartphone', 'Shanfix SMS', note('key-round', 'Copy these from the API page of your account at <a href="https://sms.shanfixtechnology.com" target="_blank" rel="noopener">sms.shanfixtechnology.com</a>.')
            . '<label class="wide"><span>Client ID</span><input name="sms_client" value="' . e(setting('sms_client')) . '" autocomplete="off" autocapitalize="none"></label><label class="wide"><span>API key</span><input type="password" name="sms_key" autocomplete="new-password" placeholder="' . $saved('sms_key') . '"></label>'
            . '<label class="wide"><span>Sender ID</span><input name="sms_sender" maxlength="11" value="' . e(setting('sms_sender')) . '"><small>An approved name on your account. Leave empty to use its default.</small></label>', $test('Save and test')],
        'mpesa' => ['smartphone', 'M-Pesa', note('key-round', 'From your app at <a href="https://developer.safaricom.co.ke" target="_blank" rel="noopener">developer.safaricom.co.ke</a>. Until all of it is filled in, visitors do not see M-Pesa.')
            . field('pay_env', ['select', 'Mode', ['options' => ['live' => 'Live', 'sandbox' => 'Practice (sandbox)']]], setting('pay_env', 'live')) . field('pay_kind', ['select', 'You receive money by', ['options' => ['paybill' => 'Paybill', 'till' => 'Till (Buy Goods)']]], setting('pay_kind', 'paybill'))
            . '<label><span>Business number</span><input name="pay_short" inputmode="numeric" value="' . e(setting('pay_short')) . '"><small>Your paybill, or the store number for a till</small></label><label data-when="pay_kind=till"><span>Till number</span><input name="pay_till" inputmode="numeric" value="' . e(setting('pay_till')) . '"></label>'
            . '<label class="wide"><span>Consumer key</span><input name="pay_key" value="' . e(setting('pay_key')) . '" autocomplete="off" autocapitalize="none"></label><label class="wide"><span>Consumer secret</span><input type="password" name="pay_secret" autocomplete="new-password" placeholder="' . $saved('pay_secret') . '"></label><label class="wide"><span>Passkey</span><input type="password" name="pay_pass" autocomplete="new-password" placeholder="' . $saved('pay_pass') . '"></label>'
            . '<label><span>Price of one soda, KES</span><input name="soda_price" type="number" min="1" max="10000" value="' . e(setting('soda_price', '100')) . '"></label>', $test('Save and test')],
        'booking' => ['calendar-clock', 'Call booking', field('book_on', ['checkbox', 'Let visitors book calls'], setting('book_on')) . note('calendar-days', 'Times that are already in your Schedule are never offered.')
            . '<fieldset class="wide days"><legend>Days</legend>' . implode('', array_map(fn($k, $l) => '<label><input type="checkbox" name="days[]" value="' . $k . '"' . (in_array($k, book_set()['days'], true) ? ' checked' : '') . '><span>' . $l . '</span></label>', array_keys(BOOK_DAYS), BOOK_DAYS)) . '</fieldset>'
            . '<label><span>From</span><input type="time" name="book_from" required value="' . e(book_set()['from']) . '"></label><label><span>Until</span><input type="time" name="book_to" required value="' . e(book_set()['to']) . '"></label>'
            . '<label><span>Minutes for each call</span><input type="number" name="book_len" min="10" max="240" value="' . book_set()['len'] . '"></label><label><span>Minutes of rest between calls</span><input type="number" name="book_gap" min="0" max="120" value="' . book_set()['gap'] . '"></label>'
            . '<label><span>Book at least this many hours before</span><input type="number" name="book_notice" min="0" max="336" value="' . book_set()['notice'] . '"></label><label><span>Days ahead they can book</span><input type="number" name="book_ahead" min="1" max="120" value="' . book_set()['ahead'] . '"></label>'
            . '<label class="wide"><span>Ways to talk</span><textarea name="book_how" rows="3">' . e(implode("\n", book_set()['how'])) . '</textarea><small>One per line</small></label><label class="wide"><span>Text above the days</span><input name="book_text" maxlength="300" value="' . e(setting('book_text')) . '" placeholder="Choose a day and time that suits you. I will call you then."></label>', ''],
        'bank' => ['landmark', 'Bank details', note('eye', 'Visitors see these when they choose to send a soda by bank. Leave the bank or account number empty to hide them.')
            . '<label><span>Bank</span><input name="bank_name" maxlength="120" value="' . e(setting('bank_name')) . '"></label><label><span>Account name</span><input name="bank_holder" maxlength="120" value="' . e(setting('bank_holder', setting('name'))) . '"></label><label><span>Account number</span><input name="bank_account" maxlength="120" value="' . e(setting('bank_account')) . '"></label><label><span>Branch</span><input name="bank_branch" maxlength="120" value="' . e(setting('bank_branch')) . '"></label><label><span>SWIFT code</span><input name="bank_swift" maxlength="120" value="' . e(setting('bank_swift')) . '"><small>For people sending from another country</small></label>', ''],
        'money' => ['banknote', 'Currencies', '<label class="wide"><span>Main currency</span><select name="currency">' . implode('', array_map(fn($c) => '<option' . ($c['code'] === base_cur() ? ' selected' : '') . '>' . e($c['code']) . '</option>', $cur)) . '</select><small>Totals are shown in this currency</small></label>'
            . implode('', array_map(fn($c) => $c['code'] === base_cur() ? '' : '<label><span>1 ' . e($c['code']) . ' in ' . base_cur() . '</span><input name="rate[' . e($c['code']) . ']" inputmode="decimal" value="' . (float) $c['rate'] . '"></label>', $cur))
            . '<h3 class="wide">Add a currency</h3><label><span>Code</span><input name="new_code" maxlength="3" placeholder="EUR"></label><label><span>Its rate in ' . base_cur() . '</span><input name="new_rate" inputmode="decimal"></label>', ''],
        'login' => ['lock', 'Login', '<label><span>Username</span><input name="username" required value="' . e($user['username']) . '" autocomplete="username" autocapitalize="none"></label><label><span>Current password</span><input type="password" name="current" required autocomplete="current-password"></label>'
            . '<label><span>New password</span><input type="password" name="new" minlength="10" autocomplete="new-password"><small>Leave empty to keep the current one</small></label><label><span>New password again</span><input type="password" name="new2" autocomplete="new-password"></label>', ''],
        default => ['', '', '', ''],
    };
    return $title ? sheet('account', $icon, $title, '?p=account', $in . $body, 'Save', '?p=account', $extra) : null;
}
