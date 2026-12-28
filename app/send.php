<?php
/**
 * Email and SMS. Every reminder goes through the outbox table, so nothing is
 * sent twice, and anything that fails can be seen and tried again.
 * SMS uses the Shanfix SMS API (sms.shanfixtechnology.com, api/v1).
 */

// ---------- Passwords kept in settings ----------
function seal(string $s): string
{
    if ($s === '') return '';
    $iv = random_bytes(12);
    $c = openssl_encrypt($s, 'aes-256-gcm', hash('sha256', (string) config('cron_key'), true), OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $c);
}
function unseal(string $s): string
{
    $b = base64_decode($s, true);
    if (!$b || strlen($b) < 29) return '';
    $p = openssl_decrypt(substr($b, 28), 'aes-256-gcm', hash('sha256', (string) config('cron_key'), true), OPENSSL_RAW_DATA, substr($b, 0, 12), substr($b, 12, 16));
    return $p === false ? '' : $p;
}

// ---------- SMS ----------

/** Kenyan mobile number as 2547XXXXXXXX, or null. Shanfix SMS does not deliver to other countries. */
function msisdn(string $phone): ?string
{
    $n = preg_replace('/^00/', '', preg_replace('/\D/', '', $phone));
    if (strlen($n) === 10 && $n[0] === '0') $n = '254' . substr($n, 1);
    elseif (strlen($n) === 9) $n = "254$n";
    return preg_match('/^254[17]\d{8}$/', $n) ? $n : null;
}
/** Plain characters only: one curly quote would more than halve the size of an SMS. */
function sms_text(string $s): string
{
    $s = strtr($s, ['’' => "'", '‘' => "'", '“' => '"', '”' => '"', '–' => '-', '—' => '-', '…' => '...', '•' => '-', "\u{a0}" => ' ', "\r" => '']);
    return mb_substr(trim(preg_replace("/\n{3,}/", "\n\n", $s)), 0, 918);
}
function sms_ready(): bool { return setting('sms_client') !== '' && unseal(setting('sms_key')) !== ''; }

/** @return array{http:int,success:bool,error?:string,maybe?:bool} the API's answer; "maybe" means it may have gone out anyway */
function sms_api(string $path, ?array $json = null): array
{
    $c = curl_init(rtrim((string) (config('sms_url') ?? 'https://sms.shanfixtechnology.com'), '/') . '/api/v1/' . $path);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json', 'X-Client-ID: ' . setting('sms_client'), 'X-API-Key: ' . unseal(setting('sms_key'))]]);
    if ($json !== null) curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($json)]);
    $b = curl_exec($c);
    $http = (int) curl_getinfo($c, CURLINFO_HTTP_CODE);
    if ($b === false) return ['http' => 0, 'success' => false, 'error' => 'Could not reach Shanfix SMS: ' . curl_error($c), 'maybe' => curl_getinfo($c, CURLINFO_PRETRANSFER_TIME) > 0];
    $j = json_decode($b, true);
    if (!is_array($j)) return ['http' => $http, 'success' => false, 'error' => "Shanfix SMS gave an unexpected answer (HTTP $http)."];
    $j['success'] = !empty($j['success']);
    if (!$j['success']) $j['error'] = $http === 401 ? 'Shanfix SMS refused the Client ID or API key. Check them in Settings.' : (string) ($j['error'] ?? "Shanfix SMS answered with HTTP $http.");
    return ['http' => $http] + $j;
}

// ---------- Email ----------

/** @return array{0:array<string,string>,1:string} headers and body: plain text, the designed version, and the picture it shows */
function mail_parts(string $subject, string $body, string $replyTo, array $x = []): array
{
    $clean = fn(string $s) => str_replace(["\r", "\n"], ' ', $s);
    $host = preg_replace('/[^a-z0-9.-]/i', '', (string) parse_url(setting('site_url'), PHP_URL_HOST)) ?: 'localhost';
    $from = filter_var(setting('mail_from'), FILTER_VALIDATE_EMAIL) ?: (filter_var(setting('smtp_user'), FILTER_VALIDATE_EMAIL) ?: "no-reply@$host");
    $r = 'r' . bin2hex(random_bytes(12)); $b = 'b' . bin2hex(random_bytes(12));
    $h = ['From' => mb_encode_mimeheader($clean(setting('name', 'Website'))) . " <$from>", 'Date' => date('r'), 'Message-ID' => '<' . bin2hex(random_bytes(12)) . '@' . substr(strrchr($from, '@'), 1) . '>', 'MIME-Version' => '1.0', 'Content-Type' => "multipart/related; type=\"multipart/alternative\"; boundary=\"$r\""];
    if (filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $h['Reply-To'] = $replyTo;
    if (!empty($x['stop'])) $h += ['List-Unsubscribe' => '<' . $clean($x['stop']) . '>', 'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click'];
    $out = "--$r\r\nContent-Type: multipart/alternative; boundary=\"$b\"\r\n\r\n";
    foreach (['plain' => mail_plain($body, $x), 'html' => mail_html($subject, $body, $x, 'cid:logo')] as $t => $c) $out .= "--$b\r\nContent-Type: text/$t; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($c)) . "\r\n";
    [$type, $pic] = mail_logo();
    return [$h, "$out--$b--\r\n\r\n--$r\r\nContent-Type: $type\r\nContent-Transfer-Encoding: base64\r\nContent-ID: <logo>\r\nContent-Disposition: inline; filename=\"logo\"\r\n\r\n" . chunk_split(base64_encode($pic)) . "\r\n--$r--\r\n"];
}

/** @return array{0:string,1:bool} the problem ('' when sent) and whether trying again may help */
function deliver_mail(string $to, string $subject, string $body, string $replyTo = '', array $x = []): array
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return ['The email address is not valid.', false];
    $subject = str_replace(["\r", "\n"], ' ', $subject);
    [$h, $b] = mail_parts($subject, $body, $replyTo, $x);
    $enc = mb_encode_mimeheader($subject);
    if (setting('smtp_host') === '') return @mail($to, $enc, $b, $h) ? ['', false] : ['This server could not send the email. Add your mailbox under Settings, Email.', true];
    try { smtp_send($to, ['To' => $to, 'Subject' => $enc] + $h, $b); return ['', false]; }
    catch (RuntimeException $x) { return [$x->getMessage(), $x->getCode() < 500]; }
}

/** Send through your own mailbox. Throws with the server's reply code when it refuses. */
function smtp_send(string $to, array $headers, string $body): void
{
    $host = setting('smtp_host'); $port = (int) setting('smtp_port', '465') ?: 465;
    $s = @stream_socket_client(($port === 465 ? 'ssl://' : 'tcp://') . "$host:$port", $no, $why, 12);
    if (!$s) throw new RuntimeException("Could not connect to the mail server $host on port $port.");
    stream_set_timeout($s, 20);
    $say = function (string $cmd, array $want, string $what) use ($s): string {
        if ($cmd !== '') fwrite($s, "$cmd\r\n");
        $r = '';
        do { $l = fgets($s, 1024); if ($l === false) throw new RuntimeException("The mail server stopped answering ($what)."); $r .= $l; } while (isset($l[3]) && $l[3] === '-');
        $code = (int) substr($r, 0, 3);
        if (!in_array($code, $want, true)) throw new RuntimeException($what === 'sign in' ? 'The mail server refused the username or password.' : 'The mail server said: ' . mb_substr(trim(preg_replace('/\s+/', ' ', mb_scrub($r))), 0, 180), $code);
        return $r;
    };
    try {
        $me = preg_replace('/[^a-z0-9.-]/i', '', (string) parse_url(setting('site_url'), PHP_URL_HOST)) ?: 'localhost';
        $say('', [220], 'greeting');
        $caps = $say("EHLO $me", [250], 'hello');
        if ($port !== 465 && stripos($caps, 'STARTTLS') !== false) {
            $say('STARTTLS', [220], 'encryption');
            if (!@stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('Could not start a secure connection to the mail server.');
            $say("EHLO $me", [250], 'hello');
        } elseif ($port !== 465 && !in_array($host, ['localhost', '127.0.0.1'], true)) throw new RuntimeException('The mail server does not offer a secure connection on this port. Use port 465.', 554);
        if (setting('smtp_user') !== '') {
            $say('AUTH LOGIN', [334], 'sign in');
            $say(base64_encode(setting('smtp_user')), [334], 'sign in');
            $say(base64_encode(unseal(setting('smtp_pass'))), [235], 'sign in');
        }
        preg_match('/<([^>]+)>$/', $headers['From'], $f);
        $say("MAIL FROM:<{$f[1]}>", [250], 'sender');
        $say("RCPT TO:<$to>", [250, 251], 'recipient');
        $say('DATA', [354], 'message');
        $head = '';
        foreach ($headers as $k => $v) $head .= "$k: $v\r\n";
        $say(preg_replace('/^\./m', '..', $head . "\r\n" . $body) . "\r\n.", [250], 'message');
        @fwrite($s, "QUIT\r\n");
    } finally { fclose($s); }
}

// ---------- Outbox ----------

/** Add a message. $x is what the email shows besides its words (see notice()); $at sends it later. $origin makes automatic ones unique, so each is only ever sent once. Returns its id, or 0 if it was already there. */
function queue_msg(string $channel, string $to, string $name, string $subject, string $body, ?string $origin = null, string $problem = '', array $x = [], string $at = ''): int
{
    $now = date('Y-m-d H:i:s');
    $addr = $channel === 'sms' ? msisdn($to) : (filter_var($to, FILTER_VALIDATE_EMAIL) ?: null);
    if (!$problem && !$addr) $problem = $channel === 'sms' ? 'Not a Kenyan mobile number. Shanfix SMS only delivers in Kenya.' : 'The email address is not valid.';
    $d = ['channel' => $channel, 'to_addr' => mb_substr($addr ?? $to, 0, 190), 'to_name' => mb_substr($name, 0, 255), 'subject' => mb_substr($subject, 0, 255), 'body' => $channel === 'sms' ? sms_text($body) : $body,
        'origin' => $origin, 'status' => $problem ? 'failed' : 'queued', 'error' => $problem, 'extra' => $x ? json_encode($x, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) : null, 'next_at' => $at ?: $now, 'created_at' => $now];
    $add = fn(array $d) => q('INSERT IGNORE INTO {outbox} (`' . implode('`,`', array_keys($d)) . '`) VALUES (' . implode(',', array_fill(0, count($d), '?')) . ')', array_values($d));
    try { $add($d); }
    catch (PDOException $p) { if (!str_contains($p->getMessage(), "'extra'")) throw $p; unset($d['extra']); $add($d); } // new files, but the office has not been opened since to update the database
    return (int) db()->lastInsertId();
}

/** Send one waiting message now. Returns '' or the problem. */
function send_one(int $id): string
{
    $now = date('Y-m-d H:i:s');
    if (q("UPDATE {outbox} SET status='sending', attempts=attempts+1, next_at=? WHERE id=? AND status='queued'", [$now, $id])->rowCount() !== 1) return '';
    $r = row('SELECT * FROM {outbox} WHERE id=?', [$id]);
    if ($r['channel'] === 'sms') {
        if (!sms_ready()) [$err, $again, $x] = ['SMS is not set up yet. Add your Shanfix SMS details in Settings.', false, []];
        else {
            $x = sms_api('sendsms.php', ['to' => $r['to_addr'], 'message' => $r['body']] + (setting('sms_sender') !== '' ? ['sender_id' => setting('sms_sender')] : []));
            $err = $x['success'] ? '' : $x['error'];
            $again = in_array($x['http'], [0, 429], true) || $x['http'] >= 500;
            if (!empty($x['maybe'])) { $again = false; $err = 'Shanfix SMS did not answer in time. The message may have been sent, so check before trying again.'; }
        }
    } else { $x = []; $more = json_decode((string) ($r['extra'] ?? ''), true) ?: []; [$err, $again] = deliver_mail($r['to_addr'], $r['subject'], $r['body'], ($more['reply'] ?? '') ?: setting('email'), $more); }
    if ($err === '') update('outbox', $id, ['status' => 'sent', 'error' => '', 'sent_at' => date('Y-m-d H:i:s'), 'units' => (float) ($x['units_charged'] ?? 0), 'gateway_id' => mb_substr((string) ($x['message_id'] ?? ''), 0, 60)]);
    else update('outbox', $id, ['status' => $again && $r['attempts'] < 5 ? 'queued' : 'failed', 'error' => mb_substr($err, 0, 255), 'next_at' => date('Y-m-d H:i:s', time() + 60 * 2 ** (int) $r['attempts'])]);
    return $err;
}

/** Send everything that is waiting, staying under the API's 60 a minute. */
function send_waiting(int $limit = 40): int
{
    // A send that was cut off half way may have gone out, so it is never repeated by itself.
    q("UPDATE {outbox} SET status='failed', error='Interrupted while sending. It may have been sent, so check before trying again.' WHERE status='sending' AND next_at<?", [date('Y-m-d H:i:s', time() - 600)]);
    $n = 0;
    foreach (rows("SELECT id FROM {outbox} WHERE status='queued' AND next_at<=? ORDER BY id LIMIT $limit", [date('Y-m-d H:i:s')]) as $r) if (send_one((int) $r['id']) === '') $n++;
    return $n;
}

/** Ask Shanfix which messages reached the phone. */
function sms_reports(): void
{
    if (!sms_ready()) return;
    $ids = array_column(rows("SELECT gateway_id, id FROM {outbox} WHERE channel='sms' AND status='sent' AND gateway_id<>'' AND sent_at>? ORDER BY id DESC LIMIT 100", [date('Y-m-d H:i:s', time() - 172800)]), 'id', 'gateway_id');
    if (!$ids) return;
    $j = sms_api('status.php?message_ids=' . rawurlencode(implode(',', array_keys($ids))));
    foreach (is_array($j['messages'] ?? null) ? $j['messages'] : [] as $m) {
        $id = $ids[(string) ($m['message_id'] ?? '')] ?? null; $s = strtolower((string) ($m['status'] ?? ''));
        if ($id && $s === 'delivered') update('outbox', (int) $id, ['status' => 'delivered']);
        elseif ($id && in_array($s, ['failed', 'rejected', 'undelivered', 'expired'], true)) update('outbox', (int) $id, ['status' => 'failed', 'error' => mb_substr((string) (($m['failed_reason'] ?? '') ?: 'It did not reach the phone.'), 0, 255)]);
    }
}

function my_phone(): string { return setting('notify_phone') ?: setting('phone1'); }

/** A message I wrote myself, by each channel chosen. */
function tell_them(string $by, array $who, string $subject, string $body, ?string $origin, string $problem = ''): array
{
    $ids = [];
    foreach (['sms' => $who['phone'], 'email' => $who['email']] as $ch => $to) if (($by === $ch || $by === 'both') && $to !== '' && ($id = queue_msg($ch, $to, $who['name'], $subject, $body, $origin ? "$origin:$ch" : null, $problem))) $ids[] = $id;
    return $ids;
}

/** {name} becomes the person's first name. */
function for_person(string $text, string $name): string { return str_replace('{name}', explode(' ', trim($name))[0] ?: 'there', $text); }
