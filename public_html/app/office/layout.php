<?php
$p = is_string($_GET['p'] ?? null) ? $_GET['p'] : 'dashboard';
$groups = ['Plan' => ['plan', []], 'Money' => ['money', ['money' => ['Overview', 'chart-column'], 'reports' => ['Reports', 'file-text']]], 'Life' => ['life', ['life' => ['Overview', 'chart-column']]], 'Marketplace' => ['shop', []], 'Notifications' => ['tell', ['notices' => ['Notifications', 'bell']]], 'Website' => ['site', ['website' => ['Overview', 'chart-column'], 'site' => ['Website content', 'globe'], 'visitors' => ['Visitors', 'eye'], 'languages' => ['Languages', 'languages'], 'seo' => ['Search engines', 'search'], 'messages' => ['Messages', 'inbox']]]];
foreach (modules() as $k => $x) if (isset($x['group'])) $groups[$x['group']][1][$k] = [$x['title'], $x['icon']];
$groups['Notifications'][1]['outbox'] = ['SMS and email', 'send'];
$groups = array_filter($groups, fn($g) => sees($g[0]));
$parent = modules()[$p]['parent'] ?? null;
$al = alerts();
$unread = (int) val('SELECT COUNT(*) FROM {messages} WHERE is_read=0');
$accent = preg_match('/^#[0-9a-f]{6}$/i', setting('accent')) ? setting('accent') : '#ff014f';
$v = fn(string $f) => '../' . $f . '?v=' . @filemtime(ROOT . '/' . $f);
$new = ['expenses' => 'Spending', 'incomes' => 'Income', 'tasks' => 'Task', 'reminders' => 'Reminder', 'events' => 'Schedule entry', 'bookings' => 'Call', 'letters' => 'Letter', 'debts_owed' => 'Someone owes me', 'debts_owe' => 'Debt I owe', 'goals' => 'Goal', 'outbox' => 'SMS or email', 'news' => 'Announcement', 'gallery' => 'Family photos', 'products' => 'Product', 'projects' => 'Project', 'docs' => 'Share documents', 'links' => 'Link', 'cards' => 'Digital card'];
$new = array_filter($new, fn($k) => sees(area($k)), ARRAY_FILTER_USE_KEY); $me = $GLOBALS['me']; $mine = my_name($me);
$waiting = ['messages' => $unread, 'quotes' => (int) val("SELECT COUNT(*) FROM {quotes} WHERE status='new'"), 'proposals' => (int) val("SELECT COUNT(*) FROM {proposals} WHERE status='new'")];
$link = fn(string $k, string $l, string $i, string $a) => '<a class="a-' . $a . '" href="?p=' . $k . '"' . ($k === $p ? ' aria-current="page"' : '') . '>' . icon($i) . '<span>' . e($l) . '</span>' . (!empty($waiting[$k]) ? "<b class=\"count\">{$waiting[$k]}</b>" : '') . '</a>';
$logo = '<svg class="logo" viewBox="90 22 120 136" aria-hidden="true"><path d="M150 34 198 62V118L150 146 102 118V62Z"/><path d="M172 74 150 61 128 74V87L172 100V113L150 126 128 113"/></svg>';
?><!doctype html>
<html lang="en" data-theme="dark" style="--accent:<?= $accent ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex,nofollow">
<title><?= e($title) ?> · Office</title><link rel="icon" href="../assets/favicon.svg" type="image/svg+xml"><link rel="manifest" href="manifest.php"><link rel="apple-touch-icon" href="../assets/icons/office-180.png"><meta name="theme-color" content="#11131c" data-dark="#11131c" data-light="#f2f3f9"><meta name="apple-mobile-web-app-title" content="My Office"><link rel="stylesheet" href="<?= $v('assets/css/office.css') ?>"><script src="<?= $v('assets/js/theme.js') ?>"></script><?php if ($p === 'cards'): ?><script src="<?= $v('assets/js/card.js') ?>" defer></script><?php endif ?><script src="<?= $v('assets/js/office.js') ?>" defer></script><script src="<?= $v('assets/js/app.js') ?>" defer></script></head>
<body class="a-<?= in_array($p, ['account', 'password'], true) ? 'plan' : area($p) ?>">
<nav id="nav" class="side" aria-label="Office">
<a class="brand" href="?"><?= $logo ?><span><?= e(explode(' ', setting('name'))[0]) ?>’s office<small><?= e(setting('company')) ?></small></span></a>
<div class="links"><?= $link('dashboard', 'Dashboard', 'layout-dashboard', 'plan') . $link('calendar', 'Calendar', 'calendar-days', 'plan') ?></div>
<?php foreach ($groups as $g => [$a, $items]): ?><details open data-group="<?= $a ?>"><summary><?= e($g) ?><?= icon('chevron-down') ?></summary><div class="links"><?php foreach ($items as $k => [$l, $i]) echo $link($k, $l, $i, $a); ?></div></details><?php endforeach ?>
</nav>
<div class="page">
<header class="topbar">
<button class="btn icon-only" id="menu" aria-expanded="false" aria-controls="nav" aria-label="Menu"><?= icon('menu') ?></button>
<button class="find" id="find"><?= icon('search') ?><span>Search anything</span><kbd>Ctrl K</kbd></button>
<span class="grow"></span>
<details class="drop"><summary class="btn primary"><?= icon('plus') ?><span>New</span></summary><div class="pop"><?php if (!$new): ?><p class="none">Nothing to add.</p><?php endif; foreach ($new as $k => $l): ?><a class="a-<?= area($k) ?>" href="?p=<?= $k ?>&amp;a=new"><span class="tile"><?= icon(modules()[$k]['icon'] ?? 'send') ?></span><?= e($l) ?></a><?php endforeach ?></div></details>
<details class="drop"><summary class="btn icon-only" aria-label="Alerts, <?= count($al) ?>"><?= icon('bell') ?><?= $al ? '<b class="dot">' . count($al) . '</b>' : '' ?></summary><div class="pop wide"><h2>Needs your attention</h2><?php if (!$al): ?><p class="none">You are up to date.</p><?php endif; foreach ($al as [$i, $ar, $t, $n, $u]): ?><a class="a-<?= $ar ?>" href="<?= e($u) ?>"><span class="tile"><?= icon($i) ?></span><span><?= e($t) ?><small><?= e($n) ?></small></span></a><?php endforeach ?></div></details>
<button class="btn icon-only" data-theme-toggle aria-label="Switch between dark and light"><?= icon('sun') ?></button>
<details class="drop"><summary class="me" aria-label="Account"><?= $me['owner'] && setting('photo') ? '<img src="../uploads/' . e(setting('photo')) . '" alt="">' : avatar($mine) ?></summary><div class="pop"><a class="a-site" href="../" target="_blank"><span class="tile"><?= icon('external-link') ?></span>View website</a><?php if ($me['owner']): ?><a class="a-plan" href="?p=account"><span class="tile"><?= icon('settings') ?></span>Settings</a><a class="a-life" href="?p=staff"><span class="tile"><?= icon('users') ?></span>People</a><?php else: ?><a class="a-plan" href="?p=password"><span class="tile"><?= icon('lock') ?></span>Change my password</a><?php endif ?><button type="button" class="btn" data-install hidden><?= icon('download') ?>Install the app</button><?= post_button('?p=logout', 'Sign out', 'log-out', 'btn') ?></div></details>
</header>
<main class="main" id="main">
<?php foreach ($_SESSION['flash'] ?? [] as [$k, $msg]): ?><p class="flash <?= $k ?>" role="status"><?= icon($k === 'ok' ? 'circle-check' : 'circle-alert') . e($msg) ?></p><?php endforeach; unset($_SESSION['flash']); ?>
<?php if (isset($GLOBALS['sheet'])): ?><div id="sheet-src" data-back="<?= e($GLOBALS['sheet'][1]) ?>"><?= $GLOBALS['sheet'][0] ?></div><?php endif ?>
<?= $content ?>
</main></div>
<nav class="tabbar" aria-label="Quick links"><?= $link('dashboard', 'Home', 'house', 'plan') . $link('calendar', 'Calendar', 'calendar-days', 'plan') ?><?php $quick = array_key_first($new); if ($quick): ?><a class="add" href="?p=<?= $quick ?>&amp;a=new" aria-label="Add: <?= e($new[$quick]) ?>"><?= icon('plus') ?></a><?php endif ?><?= sees('money') ? $link('money', 'Money', 'wallet', 'money') : (sees('site') ? $link('messages', 'Messages', 'inbox', 'site') : (sees('shop') ? $link('quotes', 'Quotes', 'receipt', 'shop') : '')) ?><button type="button" id="more"><?= icon('menu') ?><span>Menu</span></button></nav>
<dialog id="palette" aria-label="Search"><div class="pq"><?= icon('search') ?><input type="search" placeholder="Search records, or jump to a page" aria-label="Search" autocomplete="off"><kbd>Esc</kbd></div><ul></ul></dialog>
<dialog id="popup" aria-labelledby="sheet-title"></dialog>
<div id="alerts" aria-live="assertive"></div>
</body></html>
