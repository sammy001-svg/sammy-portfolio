<?php
/** Office side of the notifications: choosing, wording, trying them out, and announcements. */

const NOTICE_SAMPLE = ['name' => 'Ann'];

/** A notification filled with example details. @return array{0:string,1:string,2:string,3:array} subject, text, SMS, extra */
function notice_sample(string $key): array
{
    $d = notices()[$key];
    [$s, $b, $t] = notice_words($key, $d['tags'] + NOTICE_SAMPLE);
    $quote = in_array($key, ['message_new', 'quote_new', 'proposal_new'], true) ? 'Their own message appears here.' : '';
    return [$s, $b, $t, ['k' => $key, 'rows' => $d['rows'], 'quote' => $quote, 'button' => $d['button'] !== '' ? [$d['button'], base_url() . '/'] : null]];
}

function mail_page(string $subject, string $body, array $x): never
{
    [$type, $pic] = mail_logo();
    header('Content-Type: text/html; charset=utf-8');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src data:; frame-ancestors 'self'; base-uri 'none'; form-action 'none'");
    exit(str_replace('<head>', '<head><base target="_blank">', mail_html($subject, $body, $x, "data:$type;base64," . base64_encode($pic))));
}

/** Email and phone, side by side. */
function preview_pair(string $mailUrl, string $subject, string $sms): string
{
    $n = mb_strlen($sms); $uni = (bool) preg_match('/[^\n\r\x20-\x7E£¥èéùìòÇØøÅåÄÖÑÜ§äöñüà€]/u', $sms); [$one, $more] = $uni ? [70, 67] : [160, 153];
    $h = '<div class="pair">';
    if ($mailUrl !== '') $h .= '<section class="card seen"><header><h2>Email</h2></header><p class="subj"><span>Subject</span><b>' . e($subject) . '</b></p><iframe class="mailbox" src="' . e($mailUrl) . '" title="How the email looks" loading="lazy"></iframe></section>';
    if ($sms !== '') $h .= '<section class="card seen"><header><h2>SMS</h2><span class="muted">' . $n . ' characters, ' . ($n <= $one ? 1 : (int) ceil($n / $more)) . ' SMS</span></header><div class="phone"><div class="phone-h">' . avatar(setting('sms_sender') ?: setting('name')) . '<b>' . e(setting('sms_sender') ?: 'Shanfix SMS') . '</b></div><p class="bubble">' . nl2br(preg_replace('~https?://[^\s<]+~', '<u>$0</u>', e($sms))) . '</p></div></section>';
    return "$h</div>";
}

/** Send these now and say how it went. @param int[] $ids */
function send_report(array $ids, string $name): void
{
    foreach ($ids as $i) {
        send_one($i);
        $r = row('SELECT channel, status, error FROM {outbox} WHERE id=?', [$i]);
        $what = $r['channel'] === 'sms' ? 'SMS' : 'Email';
        if (in_array($r['status'], ['sent', 'delivered'], true)) flash("$what sent to $name.");
        else flash("$what to $name was not sent" . ($r['status'] === 'queued' ? ' yet. It will be tried again shortly' : '') . ". {$r['error']}", 'bad');
    }
}

function notice_sheet(string $key, array $rec, array $err = []): string
{
    $d = notices()[$key]; $own = $d['by'] === 'own';
    $body = $err ? note('circle-alert', 'Please fix the fields marked below.', 'bad') : note($d['icon'], '<b>When:</b> ' . e($d['when']));
    if (!$own) $body .= field('by', ['select', 'Send it by', ['options' => $d['for'] === 'me' ? WAYS : WAYS_THEM] + ($d['for'] === 'me' ? [] : ['hint' => '“Email, else SMS” uses SMS only when they gave no email'])], $rec['by']);
    $body .= '<div class="wide tags"><span>Tap a word to add it where you are typing. It is replaced with the real detail.</span><div>';
    foreach (notice_tags($key) as $t) $body .= '<button type="button" data-tag="{' . $t . '}">{' . $t . '}</button>';
    $body .= '</div></div>' . field('subject', ['text', 'Email subject'], $rec['subject'], $err['subject'] ?? '') . field('body', ['textarea', 'Email message', ['rows' => 8, 'hint' => '**bold**, ## for a heading, - for a list']], $rec['body'], $err['body'] ?? '')
        . field('sms', ['textarea', 'SMS', ['rows' => 4, 'sms' => 1]], $rec['sms'], $err['sms'] ?? '');
    $changed = array_diff_key(json_decode(setting("n_$key"), true) ?: [], ['by' => 1]);
    return sheet('notices', $d['icon'], $d['title'], "?p=notices&a=save&k=$key", $body, 'Save', "?p=notices&a=see&k=$key", $changed ? '<button class="btn" name="reset" value="1" formnovalidate>' . icon('refresh-cw') . 'Original words</button>' : '');
}

/** Everything under Notifications. */
function notices_page(bool $post, string $a): void
{
    $key = is_string($_GET['k'] ?? null) ? $_GET['k'] : ''; $d = notices()[$key] ?? null;
    if ($a !== 'list' && !$d) go('?p=notices');
    if ($a === 'list') { view('notices', [], 'Notifications'); return; }
    if ($a === 'mail') { [$s, $b, , $x] = notice_sample($key); mail_page($s, $b, $x); }
    $mine = json_decode(setting("n_$key"), true) ?: [];
    $ways = $d['for'] === 'me' ? WAYS : WAYS_THEM;
    if ($post && $a === 'by') { // the choice on the list, saved as soon as it changes
        $by = is_string($_POST['by'] ?? null) ? $_POST['by'] : '';
        if ($d['by'] !== 'own' && isset($ways[$by])) { set_setting("n_$key", json_encode(['by' => $by] + $mine, JSON_UNESCAPED_UNICODE)); flash("{$d['title']}: " . ($by === 'none' ? 'off' : $ways[$by]) . '.'); }
        go('?p=notices#' . $key);
    }
    if ($post && $a === 'test') {
        $by = ($_POST['by'] ?? '') === 'sms' ? 'sms' : 'email'; [$s, $b, $t, $x] = notice_sample($key);
        $to = $by === 'sms' ? my_phone() : setting('notify_email');
        if ($to === '') flash('Add your ' . ($by === 'sms' ? 'phone' : 'email') . ' in Settings first, so there is somewhere to send the test.', 'bad');
        else send_report([queue_msg($by, $to, setting('name'), $s, $by === 'sms' ? $t : $b, null, '', $by === 'sms' ? [] : array_filter($x))], $to);
        go("?p=notices&a=see&k=$key");
    }
    if ($post && $a === 'save') {
        $def = notices()[$key]; $err = []; $rec = ['by' => is_string($_POST['by'] ?? null) && isset($ways[$_POST['by']]) ? $_POST['by'] : notice_by($key)];
        foreach (['subject' => 200, 'body' => 5000, 'sms' => 600] as $f => $max) {
            $v = is_string($_POST[$f] ?? null) ? trim(str_replace("\r\n", "\n", $_POST[$f])) : '';
            if ($v === '' || !empty($_POST['reset'])) $v = $def[$f];
            if (mb_strlen($v) > $max) $err[$f] = "Use $max characters or fewer.";
            if (preg_match_all('/\{([^{}]*)\}/', $v, $m) && ($bad = array_diff($m[1], notice_tags($key)))) $err[$f] = '{' . reset($bad) . '} is not one of the words above.';
            $rec[$f] = $v;
        }
        if ($err) { http_response_code(422); pop(notice_sheet($key, $rec, $err), "?p=notices&a=see&k=$key"); return; }
        $keep = $def['by'] === 'own' ? [] : ['by' => $rec['by']];
        foreach (['subject', 'body', 'sms'] as $f) if ($rec[$f] !== $def[$f]) $keep[$f] = $rec[$f]; // only what I changed
        set_setting("n_$key", $keep ? json_encode($keep, JSON_UNESCAPED_UNICODE) : '');
        flash(!empty($_POST['reset']) ? 'The original words are back.' : 'Saved.');
        go("?p=notices&a=see&k=$key");
    }
    if ($a === 'edit') { $n = notice_def($key); pop(notice_sheet($key, ['by' => notice_by($key)] + $n), "?p=notices&a=see&k=$key"); return; }
    view('notice', compact('key', 'd'), $d['title']);
}

// ---------- Announcements ----------

/** Who has not had this announcement yet. */
function news_left(array $n): array
{
    $had = array_flip(array_column(rows('SELECT origin FROM {outbox} WHERE origin LIKE ?', ["news:{$n['id']}:%"]), 'origin'));
    $out = [];
    foreach (news_people($n['send_by']) as $ch => $list) foreach ($list as $addr => $s) if (!isset($had[$o = "news:{$n['id']}:" . substr(sha1($addr), 0, 20) . ":$ch"])) $out[$o] = [$ch, $s];
    return $out;
}
/** Forty every five minutes, from 8 in the morning to 8 at night. */
function news_times(int $count, ?int $from = null): array
{
    $t = $from ?? time(); $out = [];
    for ($i = 0; $i < $count; $i++) {
        if ($i && $i % 40 === 0) $t += 300;
        $h = (int) date('G', $t);
        if ($h < 8) $t = strtotime(date('Y-m-d', $t) . ' 08:00'); elseif ($h >= 20) $t = strtotime(date('Y-m-d', $t) . ' +1 day 08:00');
        $out[] = date('Y-m-d H:i:s', $t);
    }
    return $out;
}
function news_mail(array $n, string $name, string $stop): array
{
    $v = ['name' => first_name($name)];
    return [fill_in($n['title'], $v, true), fill_in($n['message'], $v, true), array_filter(['kicker' => 'News', 'stop' => $stop, 'button' => $n['button'] !== '' && $n['link'] !== '' ? [$n['button'], $n['link']] : null])];
}
function news_action(string $a, int $id): void
{
    $n = $id ? row('SELECT * FROM {news} WHERE id=?', [$id]) : null;
    if (!$n) go('?p=news');
    $back = "?p=news&a=view&id=$id"; $to = "news:$id:%";
    if ($a === 'send') {
        $left = news_left($n);
        if (!sms_ready()) $left = array_filter($left, fn($x) => $x[0] !== 'sms');
        if (!$left) { flash('There is nobody new to send it to.', 'bad'); go($back); }
        $at = news_times(count($left)); $i = 0;
        db()->beginTransaction();
        foreach ($left as $o => [$ch, $s]) {
            $stop = news_link($s, $ch === 'sms' ? 's' : 'e'); $when = $at[$i++];
            if ($ch === 'sms') queue_msg('sms', $s['phone'], $s['name'], $n['title'], fill_in(news_sms($n, $stop), ['name' => first_name($s['name'])], false), $o, '', [], $when);
            else { [$sub, $body, $x] = news_mail($n, $s['name'], $stop); queue_msg('email', $s['email'], $s['name'], $sub, $body, $o, '', $x, $when); }
        }
        update('news', $id, ['sent_at' => date('Y-m-d H:i:s'), 'people' => (int) $n['people'] + count($left)]);
        db()->commit();
        flash(count($left) . (count($left) === 1 ? ' message' : ' messages') . ($at[0] > date('Y-m-d H:i:s', time() + 60) ? ' will go out from ' . d($at[0], 'j M, H:i') . '.' : ' will go out from now.'));
    }
    if ($a === 'halt') { $c = q("DELETE FROM {outbox} WHERE origin LIKE ? AND status='queued'", [$to])->rowCount(); q('UPDATE {news} SET people=GREATEST(0,people-?) WHERE id=?', [$c, $id]); flash($c ? "Stopped. $c " . ($c === 1 ? 'message was' : 'messages were') . ' not sent.' : 'Everything had already gone out.'); }
    if ($a === 'test') {
        [$s, $b, $x] = news_mail($n, setting('name'), base_url() . '/' . page_link('updates')); $ids = [];
        if ($n['send_by'] !== 'sms' && setting('notify_email') !== '') $ids[] = queue_msg('email', setting('notify_email'), setting('name'), $s, $b, null, '', $x);
        if ($n['send_by'] !== 'email' && my_phone() !== '') $ids[] = queue_msg('sms', my_phone(), setting('name'), $s, fill_in(news_sms($n, base_url() . '/' . page_link('updates')), ['name' => first_name(setting('name'))], false));
        $ids ? send_report($ids, 'you') : flash('Add your own email or phone in Settings first.', 'bad');
    }
    go($back);
}
