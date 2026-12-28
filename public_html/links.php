<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require ROOT . '/app/qr.php';
boot();
require ROOT . '/app/site/common.php';
$links = array_values(array_filter(live_rows('links'), fn($l) => $l['kind'] === 'heading' || (link_target($l) !== '' && ($l['page'] !== 'cards' || $l['kind'] !== 'page' || live_rows('cards')))));
$url = base_url() . '/' . page_link('links');
[$pageTitle, $pageDesc, $pagePath, $ogImage] = [links_meta()['title'], links_meta()['desc'], page_link('links'), ''];
$ogKind = 'links';
$share = [$url, 'Share my links', "$name: all my links"];
require ROOT . '/app/site/head.php';
?>
<body>
<a class="skip" href="#list">Skip to the links</a>
<?php require ROOT . '/app/site/banner.php' ?>
<div class="wrap slim">
<header class="id solo-id">
<div class="face"><?php if (setting('photo')): ?><img src="uploads/<?= e(setting('photo')) ?>" alt="<?= e($name) ?>" width="200" height="200"><?php else: echo $mark; endif ?></div>
<div class="who"><h1><?= e($name) ?></h1><p class="role" data-roles="<?= e(json_encode($roles)) ?>"><?= e($roles[0] ?? '') ?></p>
<div class="links"><?php foreach ($social as $s => $u): ?><a class="key" href="<?= e($u) ?>" target="_blank" rel="noopener me" aria-label="<?= $s === 'x' ? 'X' : ucfirst($s) ?>"><?= icon($s === 'x' ? 'x-social' : $s) ?></a><?php endforeach ?>
<button class="btn fill" data-open="share" aria-haspopup="dialog"><?= icon('share-2') ?>Share</button><a class="btn" href="./"><?= icon('house') ?>Website</a></div></div>
<?= lang_picker() ?><button class="key theme" data-theme-toggle aria-label="Switch between dark and light"><?= icon('sun') ?></button>
</header>
<main id="list" tabindex="-1">
<?php if (!$links): ?><p class="lead mid">My links will be here soon.</p><?php endif ?>
<ul class="tree"><?php foreach ($links as $l): if ($l['kind'] === 'heading'): ?><li class="hd"><h2><?= e($l['title']) ?></h2></li>
<?php continue; endif; $u = link_target($l); $out = $l['kind'] === 'link' && str_starts_with($u, 'http'); ?>
<li><a class="lk<?= $l['featured'] ? ' hot' : '' ?>" href="<?= e($u) ?>"<?= $out ? ' target="_blank" rel="noopener"' : '' ?> data-count="<?= $l['id'] ?>"><span class="pic2"><?= $l['image'] ? '<img src="uploads/' . e($l['image']) . '" alt="" loading="lazy">' : icon(link_icon($l)) ?></span><span class="tx"><b><?= e($l['title']) ?></b><?php if ($l['note'] !== ''): ?><small><?= e($l['note']) ?></small><?php endif ?></span><?= icon($out ? 'arrow-up-right' : 'arrow-right', 'go') ?></a></li>
<?php endforeach ?></ul></main>
<footer class="foot"><?= $mark ?><strong><?= e($name) ?></strong><p><?= e(setting('footer')) ?></p></footer>
</div>
<?php require ROOT . '/app/site/share.php' ?>
</body></html>
