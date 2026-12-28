<!doctype html>
<html lang="en" data-theme="dark" style="--accent:<?= e(preg_match('/^#[0-9a-f]{6}$/i', setting('accent')) ? setting('accent') : '#ff014f') ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex,nofollow">
<title>Sign in</title><link rel="icon" href="../assets/favicon.svg" type="image/svg+xml"><link rel="manifest" href="manifest.php"><link rel="apple-touch-icon" href="../assets/icons/office-180.png"><meta name="theme-color" content="#11131c" data-dark="#11131c" data-light="#f2f3f9"><meta name="apple-mobile-web-app-title" content="My Office"><link rel="stylesheet" href="../assets/css/office.css?v=<?= @filemtime(ROOT . '/assets/css/office.css') ?>"><script src="../assets/js/theme.js"></script><script src="../assets/js/app.js" defer></script></head>
<body class="signin a-site"><div class="scene" aria-hidden="true"></div><main>
<svg class="logo" viewBox="90 22 120 136" aria-hidden="true"><path d="M150 34 198 62V118L150 146 102 118V62Z"/><path d="M172 74 150 61 128 74V87L172 100V113L150 126 128 113"/></svg>
<h1>Welcome back</h1><p class="muted">Sign in to your private office.</p>
<?php if ($err): ?><p class="flash bad" role="alert"><?= icon('circle-alert') . e($err) ?></p><?php endif ?>
<form method="post" action="?" class="form one"><?= csrf_field() ?>
<label><span>Username</span><input name="username" required autofocus autocapitalize="none" autocomplete="username"></label>
<label><span>Password</span><input name="password" type="password" required autocomplete="current-password"></label>
<button class="btn primary">Sign in</button></form>
</main></body></html>
