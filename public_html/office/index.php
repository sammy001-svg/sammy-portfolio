<?php
declare(strict_types=1);
const OFFICE = true;
chdir(__DIR__);
require __DIR__ . '/../app/bootstrap.php';
require ROOT . '/app/modules.php';
require ROOT . '/app/schema.php';
require ROOT . '/app/data.php';
require ROOT . '/app/due.php';
require ROOT . '/app/looks.php';
require ROOT . '/app/card.php';
require ROOT . '/app/docs.php';
require ROOT . '/app/office/ui.php';
require ROOT . '/app/office/form.php';
require ROOT . '/app/office/cards.php';
require ROOT . '/app/office/notify.php';
require ROOT . '/app/report.php';
require ROOT . '/app/office/staff.php';
require ROOT . '/app/office/words.php';
require ROOT . '/app/office/actions.php';
boot();
upgrade();
start_session();

header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Cache-Control: no-store');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; frame-ancestors 'self'; form-action 'self'; base-uri 'self'; object-src 'none'");

$p = is_string($_GET['p'] ?? null) ? $_GET['p'] : 'dashboard';
$a = is_string($_GET['a'] ?? null) ? $_GET['a'] : 'list';
$id = (int) ($_GET['id'] ?? 0);
$post = $_SERVER['REQUEST_METHOD'] === 'POST';

// ---- Sign in ----
$user = isset($_SESSION['uid']) ? row('SELECT * FROM {users} WHERE id=? AND active=1', [$_SESSION['uid']]) : null;
if ($user && (time() - ($_SESSION['seen'] ?? 0) > 7200 || !hash_equals($_SESSION['pw'] ?? '', hash('sha256', $user['password_hash'])))) {
    $_SESSION = [];
    $user = null;
}
if (!$user) {
    if (is_popup() || in_array($p, ['due', 'search', 'balance'], true)) { http_response_code(401); exit; }
    $err = '';
    if ($post) {
        csrf_check();
        $err = sign_in();
    }
    view('login', compact('err'));
    exit;
}
if ($p !== 'due') $_SESSION['seen'] = time(); // the background check must not keep a session alive
if ($post) csrf_check();
$GLOBALS['me'] = $user;
if (!may_open($p, $user) || ($post && $a === 'delete' && !$user['owner'] && !$user['can_delete'])) {
    http_response_code(403);
    if (is_popup() || $post) exit('You are not allowed to do this. Ask ' . setting('name') . ' if you need it.');
    $_GET = ['p' => 'dashboard']; view('denied', [], 'Not allowed'); exit;
}

switch ($p) {
    case 'logout':
        if ($post) { $_SESSION = []; session_destroy(); }
        go('?');
    case 'due': // polled by the open page for on-screen alerts
        header('Content-Type: application/json');
        $now = new DateTimeImmutable();
        $due = array_filter(my_agenda($now->modify('-2 minutes'), $now->modify('+1 second')), fn($x) => !$x['allDay']);
        $out = json_encode(array_values(array_map(fn($x) => ['title' => $x['title'], 'at' => $x['at']->format('H:i'), 'key' => $x['url'] . $x['at']->format('c')], $due)));
        // Without a cron job, the open office sends the reminders itself.
        if (strtotime(setting('cron_last') ?: '2000-01-01') < time() - 600) { session_write_close(); run_reminders(); }
        exit($out);
    case 'balance':
        header('Content-Type: application/json');
        exit(json_encode(sms_balance()));
    case 'search':
        header('Content-Type: application/json');
        $s = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        exit(json_encode(mb_strlen($s) > 1 ? search_all($s) : []));
    case 'money': view('money', [], 'Money'); exit;
    case 'life': view('life', [], 'Life'); exit;
    case 'seo':
        if ($post && $a === 'ping') { $why = indexnow_send(); if ($why === '') { set_setting('indexnow_last', date('Y-m-d')); flash('Your pages were sent to Bing and the other search engines.'); } else flash($why, 'bad'); go('?p=seo'); }
        view('seo', [], 'Search engines'); exit;
    case 'website': view('website', [], 'Website'); exit;
    case 'dashboard': view('dashboard', compact('user'), 'Today'); exit;
    case 'calendar': view('calendar', [], 'Calendar'); exit;
    case 'outbox': outbox($post, $a, $id); exit;
    case 'notices': notices_page($post, $a); exit;
    case 'messages': messages($post, $id); exit;
    case 'site': site($post); exit;
    case 'account': account($post, $user); exit;
    case 'staff': staff($post, $a, $id); exit;
    case 'password': my_password($post, $user); exit;
    case 'languages': languages($post, $a); exit;
    case 'visitors':
        if ($post) { set_setting('visits_off', setting('visits_off') === '1' ? '' : '1'); go('?p=visitors'); }
        view('visitors', [], 'Visitors'); exit;
    case 'reports':
        if ($a === 'export') { report_csv(is_string($_GET['m'] ?? null) ? $_GET['m'] : ''); exit; }
        view('reports', [], 'Reports'); exit;
}

$m = module($p);
if (!$m) { http_response_code(404); view('missing', [], 'Not found'); exit; }

if ($post) {
    match ($a) {
        'save' => save_record($m, $id),
        'delete' => delete_record($m, $id),
        'tick' => tick_record($m, $id),
        'upload' => $p === 'gallery' ? upload_photos($m) : go("?p=$p"),
        'plan' => make_plan($m, $id),
        'chunk' => $p === 'docs' ? take_chunk() : go("?p=$p"),
        'renew' => $p === 'docs' ? renew_link($id) : go("?p=$p"),
        'mark' => mark_lead($m, $id),
        'send', 'halt', 'test' => $p === 'news' ? news_action($a, $id) : go("?p=$p"),
        'order' => order_records($m),
        'live' => toggle_live($m, $id),
        'draw' => $p === 'cards' ? draw_card($id) : go("?p=$p"),
        'shot' => $p === 'cards' ? card_shot($id) : go("?p=$p"),
        default => go("?p=$p"),
    };
    exit;
}

$rec = $id ? find($m, $id) : null;
if ($id && !$rec) { http_response_code(404); view('missing', [], 'Not found'); exit; }
if ($a === 'print' && $p === 'letters' && $rec) { require ROOT . '/app/office/letter.php'; exit; }
if ($a === 'mail' && $p === 'news' && $rec) { [$ns, $nb, $nx] = news_mail($rec, 'Ann', base_url() . '/' . page_link('updates')); mail_page($ns, $nb, $nx); }
if ($a === 'export' && !isset($m['parent'])) { export_csv($m); exit; }
if ($p === 'docs' && $a === 'file' && ($f = row('SELECT * FROM {doc_files} WHERE id=?', [(int) ($_GET['f'] ?? 0)]))) { session_write_close(); send_file($f, true); }
if ($a === 'view' && $rec && isset($m['detail'])) { view($m['detail'], compact('m', 'rec'), $rec['title'] ?? $rec['item'] ?? ($rec['name'] ?: 'Soda')); exit; }
if ($a === 'view' && $rec && $m['children']) { view('view', compact('m', 'rec'), $rec[array_key_first($m['fields'])]); exit; }
if ($p === 'gallery' && $a === 'new') { pop(photos_sheet(), '?p=gallery'); exit; }
if ($a === 'plan' && $rec && $m['table'] === 'debts') { pop(plan_sheet($m, $rec), "?p=$p&a=view&id=$id"); exit; }
if (in_array($a, ['new', 'edit'], true)) {
    if (isset($m['parent']) && !$rec) { // a new payment, step or share needs the record it belongs to
        $pid = (int) ($_GET[$m['fk']] ?? 0);
        if (!val("SELECT id FROM {{$m['parent']}} WHERE id=?", [$pid])) go('?');
        show_form($m, [$m['fk'] => $pid] + defaults($m));
        exit;
    }
    show_form($m, $rec ?? defaults($m));
    exit;
}
if (isset($m['parent'])) go('?');
view($m['view'] ?? 'list', compact('m'), $m['title']);
