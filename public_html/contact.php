<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
boot();
$json = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
function answer(bool $ok, string $msg): never
{
    global $json;
    if ($json) { http_response_code($ok ? 200 : 422); header('Content-Type: application/json'); exit(json_encode(['ok' => $ok, 'message' => tt($msg)])); }
    header('Location: ./?sent=' . ($ok ? '1' : '0') . '#contact');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ./#contact'); exit; }
$thanks = 'Message sent. I will get back to you soon.';
$g = fn(string $k, int $max) => is_string($_POST[$k] ?? null) ? mb_substr(trim($_POST[$k]), 0, $max) : '';
if ($g('website', 10) !== '') answer(true, $thanks); // hidden field: only bots fill it
$d = ['name' => $g('name', 120), 'phone' => $g('phone', 60), 'email' => $g('email', 190), 'subject' => $g('subject', 190), 'body' => $g('body', 5000)];
if ($d['name'] === '' || $d['body'] === '') answer(false, 'Please add your name and a message.');
if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) answer(false, 'That email address does not look right.');
if ($d['email'] === '' && $d['phone'] === '') answer(false, 'Add a phone number or an email so I can reply.');
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (val('SELECT COUNT(*) FROM {messages} WHERE ip=? AND created_at>?', [$ip, date('Y-m-d H:i:s', time() - 3600)]) >= 5) answer(false, 'You have sent several messages already. Please use WhatsApp instead.');
$id = insert('messages', $d + ['ip' => $ip, 'created_at' => date('Y-m-d H:i:s')]);
notice('message_new', ['person' => $d['name'], 'contact' => $d['phone'] ?: $d['email'], 'text' => mb_strimwidth(preg_replace('/\s+/', ' ', $d['body']), 0, 160, '...')], "messages:$id", null, ['rows' => ['Subject' => $d['subject'], 'Phone' => $d['phone'], 'Email' => $d['email']], 'quote' => $d['body'], 'reply' => $d['email'], 'button' => ['Open messages', office_link('?p=messages')]]);
notice('message_thanks', [], "auto:message:$id", $d, ['open' => 1, 'button' => ['Visit my website', base_url() . '/']]);
count_win('message');
send_soon();
answer(true, $thanks);
