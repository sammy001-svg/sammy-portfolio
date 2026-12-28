<?php
// Sends a business card as a contact file (vCard).
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require ROOT . '/app/card.php';
boot();
$c = is_string($_GET['c'] ?? null) ? row('SELECT * FROM {cards} WHERE slug=? AND live=1', [$_GET['c']]) : null;
if (!$c) { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); exit('This card is not available.'); }
$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
if (!preg_match('/bot|crawl|spider|preview/i', $ua)) q('UPDATE {cards} SET saves=saves+1 WHERE id=?', [$c['id']]);
$v = vcard($c, base_url() . '/' . page_link('cards', $c['slug']));
header('Content-Type: text/vcard; charset=utf-8');
header('Content-Disposition: ' . (preg_match('/iPhone|iPad/', $ua) ? 'inline' : 'attachment') . '; filename="' . slugify($c['name']) . '.vcf"'); // an iPhone then shows its own "add contact" screen
header('X-Robots-Tag: noindex');
header('Cache-Control: no-cache');
header('Content-Length: ' . strlen($v));
echo $v;
