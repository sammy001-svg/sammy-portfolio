<?php
function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function icon(string $n, string $cls = ''): string
{
    $base = defined('OFFICE') ? '../' : '';
    return '<svg class="i ' . e($cls) . '" aria-hidden="true"><use href="' . $base . 'assets/icons.svg#' . e($n) . '"></use></svg>';
}

function lines(string $s): array { return array_values(array_filter(array_map('trim', preg_split('/(?:\r\n|\r|\n)/', $s)), 'strlen')); }

function safe_url(string $u): string { return preg_match('~^(https?://|mailto:|tel:)~i', $u) ? $u : ''; }

/** Digits only, for wa.me links. */
function wa(string $phone, string $text = ''): string
{
    return 'https://wa.me/' . preg_replace('/\D/', '', $phone) . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

function d(?string $date, string $fmt = 'j M Y'): string { return $date ? date($fmt, strtotime($date)) : ''; }

function base_cur(): string { return setting('currency', 'KES'); }
function rate(string $cur): float
{
    static $r = null;
    if ($r === null) $r = array_column(rows('SELECT code, rate FROM {currencies}'), 'rate', 'code');
    return $cur === base_cur() ? 1.0 : (float) ($r[$cur] ?? 1);
}
function in_base($amount, string $cur): float { return (float) $amount * rate($cur); }
function money($n, ?string $cur = null): string
{
    $n = (float) $n;
    return ($cur ?? base_cur()) . ' ' . number_format($n, abs($n - round($n)) < 0.005 ? 0 : 2);
}

/** Small, safe formatting: ## heading, **bold**, *italic*, - list, [text](https://link). */
function rich(string $s): string
{
    $out = '';
    foreach (preg_split('/(?:\r\n|\r|\n){2,}/', own_lines(trim($s))) as $block) {
        if ($block === '') continue;
        $h = e($block);
        $h = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $h);
        $h = preg_replace('/(?<!\*)\*([^*\n]+)\*(?!\*)/', '<em>$1</em>', $h);
        $h = preg_replace('~\[([^\]\n]+)\]\((https?://[^\s)]+)\)~', '<a href="$2" rel="noopener" target="_blank">$1</a>', $h);
        $ls = preg_split('/(?:\r\n|\r|\n)/', $h);
        if (str_starts_with($ls[0], '## ')) {
            $out .= '<h3>' . substr(array_shift($ls), 3) . '</h3>';
            if (!$ls) continue;
        }
        if (count(array_filter($ls, fn($l) => preg_match('/^[-•] /u', $l))) === count($ls)) {
            $out .= '<ul>' . implode('', array_map(fn($l) => '<li>' . preg_replace('/^[-•] /u', '', $l) . '</li>', $ls)) . '</ul>';
        } else {
            $out .= '<p>' . implode('<br>', $ls) . '</p>';
        }
    }
    return $out;
}

function slugify(string $s): string
{
    $s = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-');
    return substr($s !== '' ? $s : 'item', 0, 80);
}

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode', '1');
    session_name('sid_pf');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
        'secure' => is_https(),
    ]);
    session_start();
}
function is_https(): bool
{
    return (($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(20)); }
function csrf_field(): string { return '<input type="hidden" name="_t" value="' . csrf() . '">'; }
function csrf_check(): void
{
    if (!is_string($_POST['_t'] ?? null) || !hash_equals(csrf(), $_POST['_t'])) {
        http_response_code(403);
        exit('Your session expired. Go back, refresh the page and try again.');
    }
}

function flash(string $msg, string $kind = 'ok'): void { $_SESSION['flash'][] = [$kind, $msg]; }

/** Address of the website, without a slash at the end. */
function base_url(): string
{
    $s = rtrim(setting('site_url'), '/');
    if ($s !== '' && !preg_match('~//(localhost|127\.)~', $s)) {
        // once the site has a certificate, its addresses say https even if it was installed without one
        return is_https() && parse_url($s, PHP_URL_HOST) === ($_SERVER['HTTP_HOST'] ?? '') ? preg_replace('~^http://~i', 'https://', $s) : $s;
    }
    $dir = dirname($_SERVER['SCRIPT_NAME'] ?? '/');
    if (defined('OFFICE')) $dir = dirname($dir);
    return (is_https() ? 'https://' : 'http://') . preg_replace('/[^\w.:-]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(str_replace('\\', '/', $dir), '/');
}

/** Address of the links page, the cards page, one card, or shared documents. Short on real hosting (.htaccess), plain .php on the test server. */
function page_link(string $page, string $slug = ''): string
{
    $short = (bool) preg_match('/apache|litespeed/i', $_SERVER['SERVER_SOFTWARE'] ?? '');
    if (isset(PAGE_KINDS[$page])) return $short ? ($page === 'post' ? 'blog' : $page) . "-$slug" : "$page.php?s=$slug";
    if ($page === 'sitemap.xml') return $short ? $page : 'sitemap.php';
    if ($page === 'updates') return $slug === '' ? ($short ? 'updates' : 'updates.php') : ($short ? "updates-$slug" : "updates.php?k=$slug");
    if ($page === 'book') return $slug === '' ? ($short ? 'book' : 'book.php') : ($short ? "book-$slug" : "book.php?k=$slug");
    if ($page === 'share') return $short ? "share-$slug" : "share.php?d=$slug";
    return $slug === '' ? ($short ? $page : "$page.php") : ($short ? "card-$slug" : "cards.php?c=$slug");
}

const LINK_PAGES = ['' => ['My website', 'globe'], '#about' => ['About me', 'user'], '#resume' => ['Resume', 'file-text'], '#work' => ['My work', 'briefcase'], '#blog' => ['Blog', 'pencil'], '#contact' => ['Contact form', 'message-square'], 'cards' => ['My digital cards', 'id-card'], 'services' => ['My services', 'layers'], 'products' => ['My products', 'shopping-bag'], 'updates' => ['Get my updates', 'megaphone'], 'book' => ['Book a call', 'calendar-clock']];

/** Where a link on the links page goes. */
function link_target(array $l): string
{
    if ($l['kind'] === 'heading') return '';
    if ($l['kind'] === 'page') return in_array($l['page'], ['cards', 'services', 'products', 'updates', 'book'], true) ? page_link($l['page']) : './' . $l['page'];
    return safe_url($l['url']);
}

/** The chosen icon, or one that suits the address. */
function link_icon(array $l): string
{
    if ($l['kind'] === 'heading') return 'heading';
    if ($l['icon'] !== '' && $l['icon'] !== 'auto') return $l['icon'];
    if ($l['kind'] === 'page') return LINK_PAGES[$l['page']][1] ?? 'globe';
    $u = strtolower($l['url']);
    $at = (string) parse_url($u, PHP_URL_HOST) . (string) parse_url($u, PHP_URL_PATH);
    foreach (['~^mailto:~' => 'mail', '~^tel:~' => 'phone'] as $re => $i) if (preg_match($re, $u)) return $i;
    foreach (['~(^|\.)(wa\.me|whatsapp\.com)~' => 'whatsapp', '~(^|\.)(facebook\.com|fb\.(com|me))~' => 'facebook', '~(^|\.)instagram\.com~' => 'instagram', '~(^|\.)linkedin\.com~' => 'linkedin', '~(^|\.)github\.com~' => 'github',
        '~^(www\.)?(x|twitter)\.com~' => 'x-social', '~(^|\.)(youtube\.com|youtu\.be)~' => 'youtube', '~(^|\.)tiktok\.com~' => 'tiktok', '~(^|\.)behance\.net~' => 'behance', '~(^|\.)dribbble\.com~' => 'dribbble',
        '~^(maps\.|goo\.gl/maps|(www\.)?google\.[a-z.]+/maps)~' => 'map-pin', '~^(play\.google|apps\.apple)\.com~' => 'smartphone', '~^(www\.)?t\.me~' => 'send', '~\.pdf$~' => 'file-text'] as $re => $i) if (preg_match($re, $at)) return $i;
    return 'globe';
}
