<?php
/** One project: header picture, brief, pictures and a way to the finished website. */
require_once ROOT . '/app/site/art.php';
$kind = 'project';
$x = is_string($_GET['s'] ?? null) ? find_item($kind, $_GET['s']) : null;
if (!$x) { require ROOT . '/404.php'; exit; }
require ROOT . '/app/site/common.php';
$meta = item_meta($kind, $x); $pics = array_slice(item_pics($x), empty($x['image']) ? 0 : 1); $site2 = safe_url($x['link']);
[$pageTitle, $pageDesc, $pagePath, $ogImage] = [$meta['title'], $meta['desc'], $meta['path'], $x['image']]; $ogKind = $kind; $ogSlug = $x['slug'];
$schema = fn(string $url, string $page, string $pic) => [graph_item($kind, $x, $url, $page, $pic), graph_trail($url, [['Home', ''], ['Work', '#work'], [$x['title'], $meta['path']]])];
$more = array_slice(array_values(array_filter(live_rows('projects'), fn($y) => (int) $y['id'] !== (int) $x['id'] && item_ready($kind, $y))), 0, 3);
$chat = $phones ? wa(reset($phones)[0], "Hello $name, I saw your project “{$x['title']}” and need something like it.") : './#contact';
$open = $site2 ? '<a class="btn fill" href="' . e($site2) . '" target="_blank" rel="noopener">' . icon('external-link') . 'View project website</a>' : '';
$facts = array_filter(['Client' => $x['client'], 'Type' => $x['category'], 'Year' => $x['year'], 'Tools' => $x['tools']], 'strlen');
require ROOT . '/app/site/head.php';
$spot = 'projects';
?>
<body>
<a class="skip" href="#text">Skip to content</a>
<?php require ROOT . '/app/site/top.php' ?>
<header class="reel hero2"><div class="slide"><div class="back"><?= item_pic($x, $kind) ?></div><div class="wrap"><nav class="trail" aria-label="You are here"><a href="./">Home</a><?= icon('chevron-right') ?><a href="./#work">Work</a></nav><p class="kick"><?= e($x['category'] ?: 'Project') ?></p><h1><?= e($x['title']) ?></h1><?php if ($x['summary'] !== ''): ?><p class="say"><?= e($x['summary']) ?></p><?php endif ?><?php if ($open): ?><p class="does"><?= $open ?></p><?php endif ?></div></div></header>
<div class="wrap">
<main id="text" class="case" tabindex="-1"><div>
<?php if ($x['body'] !== ''): ?><section class="panels more-on"><h2>Project brief</h2><div class="prose"><?= rich($x['body']) ?></div></section><?php endif ?>
<?php foreach (['challenge' => 'The problem', 'solution' => 'What I did'] as $k2 => $h2) if (($x[$k2] ?? '') !== ''): ?><section class="panels more-on"><h2><?= $h2 ?></h2><div class="prose"><?= rich($x[$k2]) ?></div></section><?php endif ?>
<?php if ($res = lines($x['results'] ?? '')): ?><section class="panels more-on"><h2>Results</h2><dl class="stats won"><?php foreach ($res as $r2): [$n2, $l2] = array_pad(array_map('trim', explode('|', $r2, 2)), 2, ''); ?><div><dd><?= e($n2) ?></dd><dt><?= e($l2) ?></dt></div><?php endforeach ?></dl></section><?php endif ?>
<?php if (($x['quote'] ?? '') !== ''): ?><figure class="panels more-on quote said"><blockquote><?= nl2br(e($x['quote'])) ?></blockquote><?php if ($x['quote_by'] !== ''): ?><figcaption><?= e($x['quote_by']) ?></figcaption><?php endif ?></figure><?php endif ?>
<?php if ($pics): ?><section class="panels more-on"><h2>Pictures</h2><div class="shots"><?php foreach ($pics as $i => $pf): ?><a href="uploads/<?= e($pf) ?>" data-zoom data-pic="uploads/<?= e($pf) ?>"><img src="uploads/<?= e($pf) ?>" alt="<?= e($x['title']) ?>, picture <?= $i + 1 ?>" loading="lazy"></a><?php endforeach ?></div></section><?php endif ?>
</div><aside><?php if ($facts): ?><section class="panels"><h2>Details</h2><dl class="facts"><?php foreach ($facts as $k => $v2): ?><div><dt><?= $k ?></dt><dd><?= e($v2) ?></dd></div><?php endforeach ?></dl><?= $open ?></section><?php endif ?>
<section class="panels ask"><h2>Need something like this?</h2><p>Tell me what you want built and I will reply with the next steps.</p><a class="btn" href="<?= e($chat) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?>Chat on WhatsApp</a><button class="btn" data-open="proposal"><?= icon('file-pen-line') ?>Send a proposal</button><?php if (book_on()): ?><a class="btn" href="<?= page_link('book') ?>"><?= icon('calendar-clock') ?>Book a call</a><?php endif ?></section></aside></main>
<?php if ($more): ?><section class="also"><div class="shop-h"><h2>More of my work</h2></div><div class="wares"><?php foreach ($more as $y) echo ware($kind, $y) ?></div></section><?php endif ?>
<?php require ROOT . '/app/site/foot.php' ?>
</div>
<?php require ROOT . '/app/site/hub.php'; if ($pics) require ROOT . '/app/site/zoom.php' ?>
</body></html>
