<?php
declare(strict_types=1);

const ROOT = __DIR__ . '/..';
const PRE  = 'pf_'; // table prefix, so the site can share a cPanel database safely

mb_internal_encoding('UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require __DIR__ . '/helpers.php';
require __DIR__ . '/recur.php';
require __DIR__ . '/upload.php';
require __DIR__ . '/send.php';
require __DIR__ . '/seo.php';
require __DIR__ . '/market.php';
require __DIR__ . '/notices.php';
require __DIR__ . '/mail.php';
require __DIR__ . '/i18n.php';
require __DIR__ . '/visits.php';
require __DIR__ . '/booking.php';

function config(?string $key = null)
{
    static $c = null;
    if ($c === null) {
        $f = ROOT . '/config/config.php';
        $c = is_file($f) ? require $f : [];
    }
    return $key === null ? $c : ($c[$key] ?? null);
}

function connect(array $c): PDO
{
    $pdo = new PDO(
        "mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4",
        $c['db_user'], $c['db_pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );
    $pdo->exec("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE'");
    return $pdo;
}

function db(): PDO
{
    static $pdo = null;
    return $pdo ??= connect(config());
}

/** Run a query. {name} becomes the prefixed table name. */
function q(string $sql, array $args = []): PDOStatement
{
    $st = db()->prepare(preg_replace('/\{(\w+)\}/', '`' . PRE . '$1`', $sql));
    $st->execute($args);
    return $st;
}
function rows(string $sql, array $a = []): array { return q($sql, $a)->fetchAll(); }
function row(string $sql, array $a = []): ?array { return q($sql, $a)->fetch() ?: null; }
function val(string $sql, array $a = []) { $v = q($sql, $a)->fetchColumn(); return $v === false ? null : $v; }

function insert(string $table, array $data): int
{
    $cols = array_keys($data);
    q("INSERT INTO {{$table}} (`" . implode('`,`', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($data));
    return (int) db()->lastInsertId();
}
function update(string $table, int $id, array $data): void
{
    if (!$data) return;
    q("UPDATE {{$table}} SET " . implode(',', array_map(fn($c) => "`$c`=?", array_keys($data))) . ' WHERE id=?', [...array_values($data), $id]);
}

function setting(string $k, string $default = ''): string
{
    static $all = null;
    if ($all === null || $k === '__reload') {
        $all = [];
        foreach (rows('SELECT k, v FROM {settings}') as $r) $all[$r['k']] = $r['v'];
    }
    return $all[$k] ?? $default;
}
function set_setting(string $k, string $v): void
{
    q('INSERT INTO {settings} (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)', [$k, $v]);
}

function boot(): void
{
    set_exception_handler(function (Throwable $e) {
        error_log((string) $e);
        if (PHP_SAPI === 'cli') { fwrite(STDERR, $e->getMessage() . "\n"); exit(1); }
        if (!headers_sent()) http_response_code(500);
        exit('Something went wrong on our side. Please try again shortly.');
    });
    if (!config()) {
        if (PHP_SAPI === 'cli') exit("Not installed yet.\n");
        $up = is_file('install.php') ? '' : '../';
        header("Location: {$up}install.php");
        exit;
    }
    $tz = setting('timezone', 'Africa/Nairobi');
    date_default_timezone_set(in_array($tz, timezone_identifiers_list(), true) ? $tz : 'Africa/Nairobi');
}
