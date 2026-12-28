<?php
/**
 * Visitor numbers, kept without cookies or addresses. A visitor is a scrambled code that changes
 * every day and is thrown away the day after, so nobody can be followed from one day to the next.
 */
const WINS = ['chat' => ['WhatsApp chats opened', 'whatsapp'], 'message' => ['Messages', 'inbox'], 'quote' => ['Quote requests', 'receipt'], 'proposal' => ['Project proposals', 'handshake'], 'booking' => ['Calls booked', 'phone'], 'signup' => ['Update sign ups', 'megaphone']];

function visit_code(): string { return substr(hash_hmac('sha256', date('Y-m-d') . '|' . ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? ''), (string) config('cron_key')), 0, 20); }

/** People only: no robots, no visits of my own, and nobody whose browser asks not to be counted. */
function visit_counts(): bool
{
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    return $ua !== '' && !isset($_COOKIE['device_pf']) && ($_SERVER['HTTP_DNT'] ?? '') !== '1' && ($_SERVER['HTTP_SEC_GPC'] ?? '') !== '1' && !str_contains(strtolower($_SERVER['HTTP_SEC_PURPOSE'] ?? $_SERVER['HTTP_PURPOSE'] ?? ''), 'prefetch')
        && !preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|telegram|curl|wget|python|java\/|okhttp|headless|lighthouse|monitor|scan|http-?client|feed/i', $ua);
}

/** Where a visitor came from, in plain words. */
function visit_source(): string
{
    $u = is_string($_GET['utm_source'] ?? null) ? trim(preg_replace('/[^\w .-]/', '', $_GET['utm_source'])) : '';
    if ($u !== '') return mb_substr(ucfirst($u), 0, 40);
    $h = strtolower((string) parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_HOST));
    if ($h === '' || $h === strtolower((string) parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST))) return 'Direct or unknown';
    foreach (['google.' => 'Google', 'bing.' => 'Bing', 'duckduckgo' => 'DuckDuckGo', 'yahoo.' => 'Yahoo', 'whatsapp' => 'WhatsApp', 'wa.me' => 'WhatsApp', 'facebook' => 'Facebook', 'fb.' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'lnkd.in' => 'LinkedIn', 't.co' => 'X', 'x.com' => 'X', 'twitter' => 'X', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'github' => 'GitHub', 'chatgpt' => 'ChatGPT', 'claude.ai' => 'Claude', 'perplexity' => 'Perplexity'] as $k => $l) if (str_starts_with($h, $k) || str_contains($h, ".$k") || (strlen($k) > 6 && str_contains($h, $k))) return $l;
    return mb_substr(preg_replace('/^www\./', '', $h), 0, 40);
}

/** Count one page. Never gets in the way of showing it. */
function count_visit(string $path, string $title): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || (int) http_response_code() >= 400 || setting('visits_off') === '1' || !visit_counts()) return;
    try {
        $day = date('Y-m-d'); $h = visit_code(); $path = mb_substr($path === '' ? 'home' : $path, 0, 120); $title = mb_substr($title, 0, 160);
        $src = visit_source(); $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $dev = preg_match('/iPad|Tablet|Android(?!.*Mobile)/i', $ua) ? 'Tablet' : (preg_match('/Mobi|iPhone|Android/i', $ua) ? 'Phone' : 'Computer');
        $new = q('INSERT IGNORE INTO {seen} (day,h,src,path) VALUES (?,?,?,?)', [$day, $h, $src, $path])->rowCount();
        if (!$new) { q('UPDATE {seen} SET path=? WHERE day=? AND h=?', [$path, $day, $h]); $src = ''; }
        q('INSERT INTO {hits} (day,path,src,dev,lang,title,n,people) VALUES (?,?,?,?,?,?,1,?) ON DUPLICATE KEY UPDATE n=n+1, people=people+VALUES(people), title=VALUES(title)', [$day, $path, $src, $dev, function_exists('lang') ? lang() : 'en', $title, $new]);
        if (random_int(1, 40) === 1) q('DELETE FROM {seen} WHERE day<?', [date('Y-m-d', strtotime('-1 day'))]);
    } catch (Throwable $x) { error_log('Visits: ' . $x->getMessage()); }
}

/** Someone got in touch: remember which page they were on and where they came from. */
function count_win(string $kind): void
{
    if (isset($_COOKIE['device_pf']) || !isset(WINS[$kind]) || setting('visits_off') === '1') return;
    try {
        $s = row('SELECT * FROM {seen} WHERE day=? AND h=?', [date('Y-m-d'), visit_code()]);
        if ($kind === 'chat') { // a click, so once a day for each visitor, and only from someone who opened a page
            if (!$s || !visit_counts() || !q('UPDATE {seen} SET chat=1 WHERE day=? AND h=? AND chat=0', [$s['day'], $s['h']])->rowCount()) return;
        }
        insert('wins', ['day' => date('Y-m-d'), 'kind' => $kind, 'src' => $s['src'] ?? 'Direct or unknown', 'path' => $s['path'] ?? '']);
    } catch (Throwable $x) { error_log('Visits: ' . $x->getMessage()); }
}

/** Numbers for the office. */
function visit_report(string $from, string $to): array
{
    $a = [$from, $to]; $w = 'day BETWEEN ? AND ?';
    $days = [];
    for ($d = new DateTimeImmutable($from); $d->format('Y-m-d') <= $to; $d = $d->modify('+1 day')) $days[$d->format('Y-m-d')] = 0;
    foreach (rows("SELECT day, SUM(people) p FROM {hits} WHERE $w GROUP BY day", $a) as $r) $days[$r['day']] = (int) $r['p'];
    $by = fn(string $c, string $sum, string $x = '') => rows("SELECT $c k, SUM($sum) n FROM {hits} WHERE $w $x GROUP BY $c HAVING n>0 ORDER BY n DESC, k LIMIT 12", $a);
    $len = count($days); $pf = date('Y-m-d', strtotime("$from -$len day")); $pt = date('Y-m-d', strtotime("$from -1 day"));
    $sum = fn(string $f, string $t) => row('SELECT COALESCE(SUM(people),0) people, COALESCE(SUM(n),0) views FROM {hits} WHERE day BETWEEN ? AND ?', [$f, $t]) + ['wins' => (int) val('SELECT COUNT(*) FROM {wins} WHERE day BETWEEN ? AND ?', [$f, $t])];
    return ['days' => $days, 'now' => $sum($from, $to), 'was' => $sum($pf, $pt),
        'pages' => rows("SELECT path k, MAX(title) t, SUM(n) n FROM {hits} WHERE $w GROUP BY path ORDER BY n DESC, k LIMIT 12", $a),
        'src' => $by('src', 'people', "AND src<>''"), 'dev' => $by('dev', 'people'), 'lang' => $by('lang', 'people'),
        'wins' => array_column(rows("SELECT kind, COUNT(*) n FROM {wins} WHERE $w GROUP BY kind ORDER BY n DESC, kind", $a), 'n', 'kind'),
        'winpages' => rows("SELECT w.path k, COALESCE((SELECT MAX(title) FROM {hits} h WHERE h.path=w.path),'') t, COUNT(*) n FROM {wins} w WHERE $w AND w.path<>'' GROUP BY w.path ORDER BY n DESC, k LIMIT 8", $a),
        'winsrc' => array_column(rows("SELECT src, COUNT(*) n FROM {wins} WHERE $w GROUP BY src", $a), 'n', 'src')];
}
