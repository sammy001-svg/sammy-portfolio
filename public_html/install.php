<?php
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/modules.php';
require __DIR__ . '/app/schema.php';
if (config()) { http_response_code(404); exit('Not found.'); }
start_session();
$err = [];
// Uploads often leave empty folders behind, so make the ones that are missing and open the ones that are locked.
$folders = [];
foreach (['config', 'uploads', 'storage', 'storage/private', 'storage/shared', 'storage/og'] as $dir) {
    $path = __DIR__ . '/' . $dir;
    if (!is_dir($path)) @mkdir($path, 0755, true);
    if (is_dir($path) && !is_writable($path)) { @chmod($path, 0755); clearstatcache(); }
    if (!is_dir($path)) $folders[] = "The folder $dir is missing. Create it in File Manager, next to install.php" . (str_contains($dir, '/') ? ', inside storage.' : '.');
    elseif (!is_writable($path)) $folders[] = "The folder $dir is locked (its permissions are " . substr(sprintf('%o', (int) fileperms($path)), -3) . '). In File Manager, right-click it, choose Change Permissions and set 755.';
}
$checks = [
    'PHP 8.1 or newer (this server has ' . PHP_VERSION . ')' => PHP_VERSION_ID >= 80100,
    'PDO MySQL extension' => extension_loaded('pdo_mysql'),
    'mbstring extension' => extension_loaded('mbstring'),
    'fileinfo extension' => extension_loaded('fileinfo'),
    'GD extension (for photos)' => extension_loaded('gd'),
    'config, uploads and storage folders are writable' => !$folders,
];
$ready = !in_array(false, $checks, true);
$in = fn(string $k, string $d = '') => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : $d;
$local = (bool) preg_match('/^(localhost|127\.0\.0\.1)(:|$)/', $_SERVER['HTTP_HOST'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $ready) {
    csrf_check();
    $c = ['db_host' => $in('db_host', 'localhost'), 'db_name' => $in('db_name'), 'db_user' => $in('db_user'), 'db_pass' => (string) ($_POST['db_pass'] ?? '')];
    $pw = (string) ($_POST['password'] ?? '');
    if (!preg_match('/^[\w-]{1,64}$/', $c['db_name'])) $err[] = 'Enter the database name exactly as cPanel shows it.';
    if (!preg_match('/^[\w.:-]+$/', $c['db_host'])) $err[] = 'The database host looks wrong. On cPanel it is usually localhost.';
    if (!preg_match('/^[\w.@-]{3,60}$/', $in('username'))) $err[] = 'Choose a username of at least 3 letters or numbers.';
    if (strlen($pw) < 10) $err[] = 'Use a password of at least 10 characters. It protects your money and family records.';
    if ($pw !== ($_POST['password2'] ?? '')) $err[] = 'The two passwords do not match.';
    if ($in('notify') !== '' && !filter_var($in('notify'), FILTER_VALIDATE_EMAIL)) $err[] = 'The reminder email address is not valid.';
    if (!$err) {
        try {
            if ($local) { // on your own computer the database can be created for you
                try { (new PDO("mysql:host={$c['db_host']}", $c['db_user'], $c['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]))->exec("CREATE DATABASE IF NOT EXISTS `{$c['db_name']}` CHARACTER SET utf8mb4"); } catch (PDOException) {}
            }
            $pdo = connect($c);
            create_tables($pdo);
            if ($pdo->query('SELECT COUNT(*) FROM `' . PRE . 'users`')->fetchColumn()) {
                // Reinstalling over existing data: require the existing login rather than resetting it.
                $u = $pdo->prepare('SELECT password_hash FROM `' . PRE . 'users` WHERE username=?');
                $u->execute([$in('username')]);
                if (!password_verify($pw, (string) $u->fetchColumn())) throw new RuntimeException('This database already holds your office. Enter its existing username and password to reconnect.');
            } else {
                $pdo->prepare('INSERT INTO `' . PRE . 'users` (username,password_hash) VALUES (?,?)')->execute([$in('username'), password_hash($pw, PASSWORD_DEFAULT)]);
            }
            seed($pdo, ['site_url' => (is_https() ? 'https://' : 'http://') . preg_replace('/[^\w.:-]/', '', $_SERVER['HTTP_HOST']) . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'), 'notify_email' => $in('notify')]);
            $c['cron_key'] = bin2hex(random_bytes(16));
            if (file_put_contents('config/config.php', "<?php\nreturn " . var_export($c, true) . ";\n", LOCK_EX) === false) throw new RuntimeException('config/config.php could not be written. Check the folder permissions.');
            @chmod('config/config.php', 0600);
            header('Location: office/');
            exit;
        } catch (PDOException $e) {
            error_log((string) $e);
            $err[] = 'Could not set up the database: ' . (str_contains($e->getMessage(), '1045') ? 'the username or password was refused.' : (preg_match('/1044|1049/', $e->getMessage()) ? 'that database does not exist, or the user has not been added to it with all privileges.' : 'check the details and try again. The exact reason is in the server error log.'));
        } catch (RuntimeException $e) { $err[] = $e->getMessage(); }
    }
}
?><!doctype html>
<html lang="en" data-theme="dark"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<title>Set up your website</title><link rel="stylesheet" href="assets/css/office.css"></head>
<body class="gate"><main class="gate-box wide">
<h1>Set up your website</h1>
<p class="muted">You do this once. The page switches itself off afterwards.</p>
<ul class="checks"><?php foreach ($checks as $l => $ok): ?><li class="<?= $ok ? 'ok' : 'bad' ?>"><?= icon($ok ? 'check' : 'x') . e($l) ?></li><?php endforeach ?></ul>
<?php foreach ([...$folders, ...$err] as $m): ?><p class="flash bad" role="alert"><?= e($m) ?></p><?php endforeach ?>
<?php if ($ready): ?>
<form method="post" class="form"><?= csrf_field() ?>
<h2>Database</h2>
<label>Database name<input name="db_name" required value="<?= e($in('db_name', $local ? 'sammy_portfolio' : '')) ?>"></label>
<label>Database host<input name="db_host" required value="<?= e($in('db_host', 'localhost')) ?>"></label>
<label>Database user<input name="db_user" required value="<?= e($in('db_user', $local ? 'root' : '')) ?>"></label>
<label>Database password<input name="db_pass" type="password" autocomplete="off"></label>
<h2>Your private office login</h2>
<label>Username<input name="username" required autocomplete="username" value="<?= e($in('username')) ?>"></label>
<label>Email for reminders<input name="notify" type="email" value="<?= e($in('notify')) ?>"><small>Private. It is not shown on the website.</small></label>
<label>Password<input name="password" type="password" required minlength="10" autocomplete="new-password"><small>At least 10 characters</small></label>
<label>Password again<input name="password2" type="password" required autocomplete="new-password"></label>
<div class="actions"><button class="btn primary">Finish setup</button></div>
</form>
<?php else: ?><p class="flash bad">Fix the items marked above, then reload this page.</p><?php endif ?>
</main></body></html>
