<?php
// Counts a click on the links page. The visitor goes straight to the link; nothing about them is stored.
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
boot();
http_response_code(204);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !preg_match('/bot|crawl|spider|preview/i', $_SERVER['HTTP_USER_AGENT'] ?? '')) q('UPDATE {links} SET clicks=clicks+1 WHERE id=? AND live=1', [(int) ($_POST['l'] ?? 0)]);
