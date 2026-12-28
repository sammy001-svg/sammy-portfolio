<?php
/** One service or product. Needs $kind. */
require_once ROOT . '/app/site/art.php';
$x = is_string($_GET['s'] ?? null) ? find_item($kind, $_GET['s']) : null;
if (!$x) { require ROOT . '/404.php'; exit; }
require ROOT . '/app/site/common.php';
$t = PAGE_KINDS[$kind]; $goods = $kind === 'product'; $meta = item_meta($kind, $x); $pics = item_pics($x);
[$pageTitle, $pageDesc, $pagePath, $ogImage] = [$meta['title'], $meta['desc'], $meta['path'], $x['image'] ?? '']; $ogKind = $kind; $ogSlug = $x['slug'];
$schema = fn(string $url, string $page, string $pic) => array_values(array_filter([graph_item($kind, $x, $url, $page, $pic), graph_trail($url, [['Home', ''], [ucfirst($t), page_link($t)], [$x['title'], $meta['path']]])]));
$more = array_values(array_filter(live_rows($t), fn($y) => (int) $y['id'] !== (int) $x['id'] && item_ready($kind, $y)));
usort($more, fn($a, $b) => (($b['category'] ?? '') === ($x['category'] ?? '')) <=> (($a['category'] ?? '') === ($x['category'] ?? '')));
$chat = $phones ? wa(reset($phones)[0], "Hello $name, I am interested in " . $x['title'] . '. ' . base_url() . "/{$meta['path']}") : '';
$stock = $goods ? $x['stock'] : ''; $u = $kind;
require ROOT . '/app/site/head.php';
$spot = $t;
?>
<body>
<a class="skip" href="#item">Skip to content</a>
<?php require ROOT . '/app/site/top.php' ?>
<div class="wrap">
<nav class="trail" aria-label="You are here"><a href="./">Home</a><?= icon('chevron-right') ?><a href="<?= page_link($t) ?>"><?= ucfirst($t) ?></a><?php if (!empty($x['category'])): echo icon('chevron-right') ?><a href="<?= e(page_link($t) . '?c=' . slugify($x['category'])) ?>"><?= e($x['category']) ?></a><?php endif ?></nav>
<main id="item" class="buy" tabindex="-1">
<div class="view2"><?php if ($pics): ?><a class="shot" href="uploads/<?= e($pics[0]) ?>" data-zoom><img src="uploads/<?= e($pics[0]) ?>" alt="<?= e($x['title']) ?>"></a><?php if (count($pics) > 1): ?><div class="thumbs"><?php foreach ($pics as $i => $pf): ?><button data-pic="uploads/<?= e($pf) ?>" aria-label="Picture <?= $i + 1 ?> of <?= count($pics) ?>"<?= $i ? '' : ' aria-current="true"' ?>><img src="uploads/<?= e($pf) ?>" alt="" loading="lazy"></button><?php endforeach ?></div><?php endif; else: ?><div class="shot"><?= item_pic($x, $kind) ?></div><?php endif ?></div>
<div class="panels deal"><p class="kicker"><?= e(($x['category'] ?? '') ?: ucfirst($kind)) ?></p><h1><?= e($x['title']) ?></h1><?php if ($x['summary'] !== ''): ?><p class="lead"><?= e($x['summary']) ?></p><?php endif ?>
<p class="cost"><?= e(price_text($x)) ?><?php if (!empty($x['price_note']) && (float) $x['price'] > 0): ?><small><?= e($x['price_note']) ?></small><?php endif ?></p>
<?php if ($stock): ?><p class="stock s-<?= slugify($stock) ?>"><i></i><?= e($stock) ?></p><?php endif ?>
<button class="btn fill" data-open="quote" aria-haspopup="dialog"><?= icon('receipt') ?>Ask for a quotation</button><?php if ($chat): ?><a class="btn" href="<?= e($chat) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?>Chat on WhatsApp</a><?php endif; if (book_on() && !$goods): ?><a class="btn" href="<?= page_link('book') ?>"><?= icon('calendar-clock') ?>Book a call</a><?php endif ?>
<ul class="ticks"><?php foreach ($goods ? ['Say how many pieces you need', 'Give your own budget', 'Get a quotation before you pay'] : ['Tell me your budget', 'Get a quotation before work starts', 'One person from design to delivery'] as $y): ?><li><?= icon('check') . $y ?></li><?php endforeach ?></ul></div>
</main>
<?php if ($x['body'] !== ''): ?><section class="panels more-on"><h2><?= $goods ? 'About this product' : 'What you get' ?></h2><div class="prose"><?= rich($x['body']) ?></div></section><?php endif ?>
<?php if ($more): ?><section class="also"><div class="shop-h"><h2>More <?= $t ?></h2><a class="btn" href="<?= page_link($t) ?>">See all<?= icon('arrow-right') ?></a></div><div class="wares"><?php foreach (array_slice($more, 0, 3) as $y) echo ware($kind, $y) ?></div></section><?php endif ?>
<?php require ROOT . '/app/site/foot.php' ?>
</div>
<?php require ROOT . '/app/site/hub.php'; $ask = $x; require ROOT . '/app/site/quote.php'; if ($pics) require ROOT . '/app/site/zoom.php' ?>
</body></html>
