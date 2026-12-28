<?php
/** The services and products catalogues. Needs $kind. */
require ROOT . '/app/site/common.php';
require_once ROOT . '/app/site/art.php';
$t = PAGE_KINDS[$kind]; $goods = $kind === 'product';
$all = array_values(array_filter(live_rows($t), fn($x) => item_ready($kind, $x)));
$cats = []; foreach ($all as $x) { $c = ($x['category'] ?? '') ?: 'Other'; $cats[slugify($c)] ??= [$c, 0]; $cats[slugify($c)][1]++; }
$cat = is_string($_GET['c'] ?? null) && isset($cats[$_GET['c']]) ? $_GET['c'] : '';
$top = array_values(array_filter($all, fn($x) => !empty($x['featured']))) ?: array_slice($all, 0, 4);
$meta = catalog_meta($kind, count($all));
[$pageTitle, $pageDesc, $pagePath, $ogImage] = [$meta['title'], $meta['desc'], $meta['path'], '']; $ogKind = $t; $private = !$all;
$schema = fn(string $url, string $page) => [['@type' => 'CollectionPage', '@id' => "$page#page", 'url' => $page, 'name' => $pageTitle, 'isPartOf' => ['@id' => "$url/#website"], 'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => array_map(fn($x, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $x['title'], 'url' => "$url/" . page_link($kind, $x['slug'])], $all, array_keys($all))]],
    graph_trail($url, [['Home', ''], [ucfirst($t), $meta['path']]])];
require ROOT . '/app/site/head.php';
$spot = $t;
?>
<body>
<a class="skip" href="#shop">Skip to the list</a>
<?php require ROOT . '/app/site/top.php' ?>
<section class="reel" aria-roledescription="carousel" aria-label="Featured <?= $t ?>"><div class="track2" tabindex="-1">
<?php foreach ($top as $i => $x): $u = page_link($kind, $x['slug']); ?><div class="slide" role="group" aria-roledescription="slide" aria-label="<?= $i + 1 ?> of <?= count($top) ?>"><div class="back"><?= item_pic($x, $kind) ?></div><div class="wrap"><p class="kick"><?= e(($x['category'] ?? '') ?: ucfirst($t)) ?></p><h2><?= e($x['title']) ?></h2><p class="say"><?= e(snippet(tt($x['summary']) ?: own_lines($x['body']), 170)) ?></p><p class="cost"><?= e(price_text($x)) ?><?php if (!empty($x['price_note']) && (float) $x['price'] > 0): ?><small><?= e($x['price_note']) ?></small><?php endif ?></p>
<p class="does"><a class="btn fill" href="<?= e($u) ?>">Read more<?= icon('arrow-right') ?></a><a class="btn glass" href="<?= e($u) ?>#quote" data-open="quote" data-item="<?= e($x['slug']) ?>" data-title="<?= e($x['title']) ?>" data-price="<?= e(price_text($x)) ?>">Ask for a quotation</a></p></div></div><?php endforeach ?>
<?php if (!$top): ?><div class="slide"><div class="back"><?= art('megaphone') ?></div><div class="wrap"><p class="kick">My Marketplace</p><h2>Tell me what you need</h2><p class="say">Say what you are looking for, how many pieces and your budget. I will reply with a quotation.</p><p class="does"><button class="btn fill" data-open="quote"><?= icon('receipt') ?>Ask for a quotation</button></p></div></div><?php endif ?>
</div><?php if (count($top) > 1): ?><div class="wrap ctl"><button class="key" data-go="-1" aria-label="Previous"><?= icon('chevron-left') ?></button><span class="dots"><?php foreach ($top as $i => $x): ?><button data-to="<?= $i ?>" aria-label="Show <?= e($x['title']) ?>"<?= $i ? '' : ' aria-current="true"' ?>></button><?php endforeach ?></span><button class="key" data-go="1" aria-label="Next"><?= icon('chevron-right') ?></button><button class="key" data-hold aria-pressed="false" aria-label="Stop the banner moving"><b></b></button></div><?php endif ?></section>
<div class="wrap">
<main id="shop" class="shop" tabindex="-1">
<div class="shop-h"><div><h1><?= $goods ? 'Products' : 'Services' ?></h1><p><?= $all ? ($goods ? 'Choose a product, or tell me your budget and how many you need.' : 'Choose a service to see what is included and ask for a quotation.') : 'The catalogue is being prepared. You can already ask me for anything you need.' ?></p></div>
<?php if (count($all) > 3): ?><label class="seek"><?= icon('search') ?><input type="search" data-seek placeholder="Search <?= $t ?>" aria-label="Search <?= $t ?>"></label><?php endif ?></div>
<?php if ($all): ?><div class="shop-b<?= count($cats) < 2 ? ' plain' : '' ?>"><?php if (count($cats) > 1): ?><nav class="cats" aria-label="Categories"><h2>Categories</h2><a href="<?= $meta['path'] ?>" data-cat=""<?= $cat === '' ? ' aria-current="true"' : '' ?>>All <?= $t ?><b><?= count($all) ?></b></a><?php foreach ($cats as $k => [$l, $n]): ?><a href="<?= e($meta['path'] . (str_contains($meta['path'], '?') ? '&' : '?') . "c=$k") ?>" data-cat="<?= e($k) ?>"<?= $cat === (string) $k ? ' aria-current="true"' : '' ?>><?= e($l) ?><b><?= $n ?></b></a><?php endforeach ?></nav><?php endif ?>
<div><p class="sr" role="status" data-found></p><div class="wares"><?php foreach ($all as $x) echo ware($kind, $x, $cat !== '' && slugify(($x['category'] ?? '') ?: 'Other') !== $cat) ?></div><p class="none" hidden>Nothing matches. <button class="btn" data-open="quote">Ask for it instead</button></p></div></div><?php endif ?>
<section class="ask2"><div><h2><?= $goods ? 'Looking for something else?' : 'Not sure which one you need?' ?></h2><p><?= $goods ? 'Tell me the product, the number of pieces and your budget.' : 'Tell me what you want to get done and I will suggest the right one.' ?></p></div><button class="btn fill" data-open="quote"><?= icon('receipt') ?>Ask for a quotation</button><?php if ($main): ?><a class="btn" href="<?= e($main) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?>WhatsApp</a><?php endif ?></section>
</main>
<?php require ROOT . '/app/site/foot.php' ?>
</div>
<?php require ROOT . '/app/site/hub.php'; $ask = null; require ROOT . '/app/site/quote.php' ?>
</body></html>
