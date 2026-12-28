<?php
/** Quote requests, project proposals and sodas from the website. Answers in JSON. */
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require ROOT . '/app/modules.php';
boot();
header('Content-Type: application/json'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
$say = function (bool $ok, string $msg, array $x = []): never { http_response_code($ok ? 200 : 422); exit(json_encode(['ok' => $ok, 'message' => tt($msg)] + $x)); };
$now = date('Y-m-d H:i:s');

// ---- How is that payment doing? ----
if (isset($_GET['gift'])) {
    $g = is_string($_GET['gift']) && preg_match('/^[a-f0-9]{32}$/', $_GET['gift']) ? row('SELECT * FROM {gifts} WHERE token=?', [$_GET['gift']]) : null;
    if (!$g) { http_response_code(404); exit(json_encode(['status' => 'failed', 'message' => tt('That payment was not found.')])); }
    if ($g['status'] === 'pending' && $g['checkout_id'] !== '' && strtotime($g['created_at']) < time() - 12
        && q('UPDATE {gifts} SET asked_at=? WHERE id=? AND (asked_at IS NULL OR asked_at<?)', [$now, $g['id'], date('Y-m-d H:i:s', time() - 9)])->rowCount()) { stk_check($g); $g = row('SELECT * FROM {gifts} WHERE id=?', [$g['id']]); }
    exit(json_encode(['status' => $g['status'], 'message' => tt($g['status'] === 'paid' ? 'Thank you. Your ' . money($g['amount'], $g['currency']) . ' has arrived.' : $g['problem']), 'receipt' => $g['status'] === 'paid' ? $g['reference'] : '']));
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ./'); exit; }

$f = fn(string $k, int $max = 190) => is_string($_POST[$k] ?? null) ? mb_substr(trim(str_replace("\r\n", "\n", mb_scrub($_POST[$k]))), 0, $max) : '';
$bad = fn(string $k, string $m) => $say(false, $m, ['field' => $k]);
$amount = function (string $k, string $what) use ($f, $bad): float { $n = str_replace([',', ' '], '', $f($k, 20)); if ($n === '') return 0.0; if (!is_numeric($n) || $n < 0 || $n > 999999999999) $bad($k, "$what must be a number."); return round((float) $n, 2); };
$day = function (string $k, string $what) use ($f, $bad): ?string { $v = $f($k, 10); if ($v === '') return null; $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v); if (!$d || $d->format('Y-m-d') !== $v || $v < date('Y-m-d') || $v > date('Y-m-d', strtotime('+10 year'))) $bad($k, "$what must be today or later."); return $v; };
$cur = val('SELECT code FROM {currencies} WHERE code=?', [$f('currency', 3)]) ?: 'KES';
$what = $f('what', 12); $table = ['quote' => 'quotes', 'proposal' => 'proposals', 'soda' => 'gifts'][$what] ?? null;
if (!$table) $say(false, 'Something was missing. Refresh the page and try again.');
if ($f('website', 10) !== '') $say(true, 'Sent. Thank you.'); // hidden field: only bots fill it
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (val("SELECT COUNT(*) FROM {{$table}} WHERE ip=? AND created_at>?", [$ip, date('Y-m-d H:i:s', time() - 3600)]) >= 8) $say(false, 'You have sent several already. Please use WhatsApp instead.');

$d = ['name' => $f('name', 120), 'phone' => $f('phone', 40), 'ip' => $ip, 'created_at' => $now];
if ($what !== 'soda') {
    if ($d['name'] === '') $bad('name', 'Please add your name.');
    $d['email'] = $f('email');
    if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $bad('email', 'That email address does not look right.');
    if ($d['phone'] !== '' && !preg_match('/^\+?[\d ()-]{7,25}$/', $d['phone'])) $bad('phone', 'That phone number does not look right.');
    if ($d['phone'] === '' && $d['email'] === '') $bad('phone', 'Add a phone number or an email so I can reply.');
}
$chat = fn(string $t) => setting('phone1') !== '' ? wa(setting('phone1'), $t) : '';

if ($what === 'quote') {
    $kind = in_array($f('kind', 10), ['product', 'service'], true) ? $f('kind', 10) : 'other';
    $x = $kind !== 'other' && $f('item', 100) !== '' ? row('SELECT title FROM {' . PAGE_KINDS[$kind] . '} WHERE slug=? AND live=1', [$f('item', 100)]) : null;
    $d += ['status' => 'new', 'kind' => $x ? $kind : 'other', 'item' => $x['title'] ?? $f('need'), 'quantity' => $amount('quantity', 'The number of pieces'), 'budget' => $amount('budget', 'The budget'), 'currency' => $cur, 'needed_by' => $day('needed_by', 'The date'), 'message' => $f('message', 4000), 'notes' => ''];
    if ($d['item'] === '') $bad('need', 'Say what you need.');
    if ($kind === 'product' && $x && $d['quantity'] < 1) $bad('quantity', 'How many pieces do you need?');
    if ($d['quantity'] > 999999) $bad('quantity', 'That number of pieces is too large.');
    $id = insert('quotes', $d);
    $sum = $d['item'] . ($d['quantity'] > 0 ? ', ' . (float) $d['quantity'] . ' pieces' : '') . ($d['budget'] > 0 ? ', budget ' . money($d['budget'], $cur) : '') . ($d['needed_by'] ? ', needed by ' . d($d['needed_by']) : '');
    $rows = ['Pieces' => $d['quantity'] > 0 ? (float) $d['quantity'] : '', 'Budget' => $d['budget'] > 0 ? money($d['budget'], $cur) : '', 'Needed by' => d($d['needed_by'])];
    $contact = $d['phone'] ?: $d['email'];
    notice('quote_new', ['person' => $d['name'], 'item' => $d['item'], 'contact' => $contact, 'short' => ltrim(mb_substr($sum, mb_strlen($d['item'])), ', ')], "quotes:$id", null, ['rows' => $rows + ['Phone' => $d['phone'], 'Email' => $d['email']], 'quote' => $d['message'], 'reply' => $d['email'], 'button' => ['Reply in my office', office_link("?p=quotes&a=view&id=$id")]]);
    // their own words are never repeated back: the address may belong to someone else
    notice('quote_thanks', ['item' => $x['title'] ?? 'a quotation'], "auto:quote:$id", $d, ['open' => 1, 'rows' => array_combine(['Pieces', 'Your budget', 'Needed by'], $rows), 'button' => ['Visit my marketplace', base_url() . '/' . page_link($kind === 'product' ? 'products' : 'services')]]);
    count_win('quote'); send_soon();
    $say(true, 'Your request has been sent. I will reply with a quotation.', ['chat' => $chat("Hello, I am {$d['name']}. I just asked for a quotation: $sum.")]);
}
if ($what === 'proposal') {
    $types = options(module('proposals')['fields']['type']);
    $d += ['status' => 'new', 'title' => $f('title'), 'company' => $f('company'), 'type' => array_key_exists($f('type', 60), $types) ? $f('type', 60) : 'Other', 'start_on' => $day('start_on', 'The start date'), 'duration' => $f('duration', 100), 'goal' => $f('goal', 5000), 'benefits' => $f('benefits', 5000), 'details' => $f('details', 5000), 'budget' => $amount('budget', 'The budget'), 'currency' => $cur, 'notes' => ''];
    foreach (['title' => 'Give the project a name.', 'goal' => 'Say what the project is meant to achieve.', 'benefits' => 'Say who benefits and how.', 'duration' => 'Say how long the project will take.'] as $k => $m) if ($d[$k] === '') $bad($k, $m);
    if (!$d['start_on']) $bad('start_on', 'Choose when you would like to start.');
    $id = insert('proposals', $d);
    notice('proposal_new', ['person' => $d['name'], 'title' => $d['title'], 'contact' => $d['phone'] ?: $d['email']], "proposals:$id", null, ['rows' => ['Company' => $d['company'], 'Type' => $d['type'], 'Start' => d($d['start_on']), 'Takes' => $d['duration'], 'Budget' => $d['budget'] > 0 ? money($d['budget'], $cur) : '', 'Phone' => $d['phone'], 'Email' => $d['email']], 'quote' => $d['goal'], 'reply' => $d['email'], 'button' => ['Read the proposal', office_link("?p=proposals&a=view&id=$id")]]);
    notice('proposal_thanks', [], "auto:proposal:$id", $d, ['open' => 1, 'rows' => ['Type' => $d['type'], 'Proposed start' => d($d['start_on'])], 'button' => ['See my work', base_url() . '/#work']]);
    count_win('proposal'); send_soon();
    $say(true, 'Your proposal has been sent. I will read it and get back to you.', ['chat' => $chat("Hello, I am {$d['name']}. I just sent you a project proposal: {$d['title']}.")]);
}

// ---- Soda ----
$n = $amount('amount', 'The amount'); $bank = $f('method', 10) === 'bank';
if ($n < 1) $bad('amount', 'Choose an amount.');
$d += ['amount' => $n, 'currency' => $bank ? $cur : 'KES', 'method' => $bank ? 'bank' : 'mpesa', 'status' => $bank ? 'sent' : 'pending', 'reference' => $bank ? $f('reference', 60) : '', 'message' => $f('message', 500), 'token' => bin2hex(random_bytes(16))];
if ($bank) {
    if (!bank_ready()) $say(false, 'Bank transfer is not available right now.');
    $id = insert('gifts', $d);
    soda_told($d + ['id' => $id]); send_soon();
    $say(true, 'Thank you. I will look out for it.');
}
if (!mpesa_ready()) $say(false, 'M-Pesa is not available right now.');
$to = msisdn($d['phone']);
if (!$to) $bad('phone', 'Enter a Safaricom number, such as 0712 345 678.');
if ($n > 250000) $bad('amount', 'M-Pesa allows up to KES 250,000 at a time.');
$n = (int) ceil($n); $d['amount'] = $n; $d['phone'] = "+$to";
if (val("SELECT COUNT(*) FROM {gifts} WHERE phone=? AND status='pending' AND created_at>?", ["+$to", date('Y-m-d H:i:s', time() - 60)])) $bad('phone', 'A request is already waiting on that phone. Finish it, or try again in a minute.');
$id = insert('gifts', $d);
[$code, $why] = stk_push($to, $n, "Soda $id");
if ($code === '') { q("UPDATE {gifts} SET status='failed', problem=? WHERE id=? AND status='pending'", [$why, $id]); $say(false, $why); }
update('gifts', $id, ['checkout_id' => $code]);
$say(true, "Check your phone and enter your M-Pesa PIN to send KES " . number_format($n) . '.', ['wait' => $d['token']]);
