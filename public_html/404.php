<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';
boot();
http_response_code(404);
header('X-Robots-Tag: noindex');
require ROOT . '/app/site/common.php';
$private = true; $noHub = true; $base = true; // a wrong address can be any folder deep, so links are counted from the top of the site
[$pageTitle, $pageDesc, $pagePath, $ogImage] = ["Page not found | $name", '', '', ''];
$more = array_values(array_filter(site_pages(), fn($p) => in_array($p['kind'], ['service', 'links'], true)));
require ROOT . '/app/site/head.php';
$idTag = 'p';
?>
<body>
<?php require ROOT . '/app/site/banner.php' ?>
<div class="wrap">
<?php require ROOT . '/app/site/idcard.php' ?>
<main class="panels gate lost"><span class="ico"><?= icon('search') ?></span><h1>Page not found</h1><p>This page may have moved, or the address may be incomplete.</p><p><a class="btn fill" href="./"><?= icon('house') ?>Go to the home page</a></p>
<?php if ($more): ?><ul class="ticks"><?php foreach ($more as $p): ?><li><?= icon('arrow-right') ?><a href="<?= e($p['path']) ?>"><?= e($p['name']) ?></a></li><?php endforeach ?></ul><?php endif ?></main>
<?php require ROOT . '/app/site/foot.php' ?>
</div></body></html>
