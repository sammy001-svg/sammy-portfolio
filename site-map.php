<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
boot();
require ROOT . '/app/site/common.php';
[$pageTitle, $pageDesc, $pagePath, $ogImage] = ["Site map | $name", "Every page on the website of $name: services, work, articles, links and digital cards.", page_link('site-map'), ''];
$set = [];
foreach (site_pages() as $p) $set[['service' => 'Services', 'services' => 'Services', 'product' => 'Products', 'products' => 'Products', 'project' => 'Work', 'post' => 'Blog'][$p['kind']] ?? 'Main pages'][] = [$p['name'], $p['path'] ?: './', $p['desc']];
array_splice($set['Main pages'], 1, 0, [['Resume', './#resume', 'Experience, education and skills.'], ['Work', './#work', setting('work_intro')], ['Contact', './#contact', setting('contact_text')]]);
uksort($set, fn($a, $b) => ($b === 'Main pages') <=> ($a === 'Main pages'));
require ROOT . '/app/site/head.php';
$idTag = 'p';
?>
<body>
<a class="skip" href="#text">Skip to content</a>
<?php require ROOT . '/app/site/banner.php' ?>
<div class="wrap">
<?php require ROOT . '/app/site/idcard.php' ?>
<main id="text" class="panels map" tabindex="-1"><h1>Site map</h1><?php foreach ($set as $h => $all): ?><section><h2><?= $h ?></h2><ul><?php foreach ($all as [$n, $u, $t]): ?><li><a href="<?= e($u) ?>"><?= e($n) ?></a><span><?= e($t) ?></span></li><?php endforeach ?></ul></section><?php endforeach ?></main>
<?php require ROOT . '/app/site/foot.php' ?>
</div></body></html>
