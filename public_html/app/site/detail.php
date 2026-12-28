<?php
/** One article on its own page. */
$kind = 'post';
$x = is_string($_GET['s'] ?? null) ? find_item($kind, $_GET['s']) : null;
if (!$x) { require ROOT . '/404.php'; exit; }
require ROOT . '/app/site/common.php';
$meta = item_meta($kind, $x);
[$pageTitle, $pageDesc, $pagePath, $ogImage] = [$meta['title'], $meta['desc'], $meta['path'], $meta['image']];
$ogKind = $kind; $ogSlug = $x['slug'];
$sec = ['Blog', '#blog', 'More articles']; $ogType = 'article';
$schema = fn(string $url, string $page, string $pic) => [graph_item($kind, $x, $url, $page, $pic), graph_trail($url, [['Home', ''], [$sec[0], $sec[1]], [$x['title'], $meta['path']]])];
$topic = $x['topic'] ?? ''; $mins = max(1, (int) round(str_word_count(plain($x['body'])) / 200));
$same = $topic !== '' ? array_column(rows('SELECT id FROM {posts} WHERE topic=? AND id<>?', [$topic, $x['id']]), 'id') : [];
$more = array_slice(array_values(array_filter(site_pages(), fn($p) => $p['kind'] === $kind && $p['id'] !== (int) $x['id'])), 0, 60);
usort($more, fn($a, $b) => in_array($b['id'], $same) <=> in_array($a['id'], $same)); $more = array_slice($more, 0, 6); // the same topic first
$offers = array_values(array_filter(site_pages(), fn($p) => $p['kind'] === 'service'));
$ask = "Hello $name, I read about “{$x['title']}” on your website.";
require ROOT . '/app/site/head.php';
$idTag = 'p';
?>
<body>
<a class="skip" href="#text">Skip to content</a>
<?php require ROOT . '/app/site/banner.php' ?>
<div class="wrap">
<?php $main = $phones ? wa(reset($phones)[0], $ask) : ''; require ROOT . '/app/site/idcard.php' ?>
<div class="detail">
<main id="text" class="panels" tabindex="-1"><article>
<nav class="trail" aria-label="You are here"><a href="./">Home</a><?= icon('chevron-right') ?><a href="./<?= $sec[1] ?>"><?= $sec[0] ?></a></nav>
<h1><?= e($x['title']) ?></h1>
<p class="doc-meta"><span><?= icon('calendar-days') ?><time datetime="<?= $x['published_on'] ?>"><?= d($x['published_on'], 'j F Y') ?></time></span><span><?= icon('user') . e($name) ?></span><span><?= icon('book-open') . $mins ?> min read</span><?php if ($topic !== ''): ?><span><?= icon('tag') . e($topic) ?></span><?php endif ?></p>
<?php if (!empty($x['image'])): ?><img class="cover" src="uploads/<?= e($x['image']) ?>" alt="<?= e($x['title']) ?>"><?php endif ?>
<div class="prose"><?= rich($x['body']) ?></div>
</article></main>
<aside><section class="panels ask"><h2>Need help with something?</h2><p>Tell me what you need. I will reply with the next steps.</p><?php if ($main): ?><a class="btn fill" href="<?= e($main) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?>WhatsApp</a><?php endif ?><a class="btn" href="./#contact"><?= icon('message-square') ?>Send a message</a><?php if (book_on()): ?><a class="btn" href="<?= page_link('book') ?>"><?= icon('calendar-clock') ?>Book a call</a><?php endif ?></section>
<?php foreach ([[$sec[2], $more], ['What I do', $offers]] as [$h, $set]) if ($set): ?><section class="panels nexts"><h2><?= $h ?></h2><ul><?php foreach ($set as $p): ?><li><a href="<?= e($p['path']) ?>"><?= e($p['name']) . icon('arrow-right') ?></a></li><?php endforeach ?></ul></section><?php endif ?>
</aside></div>
<?php require ROOT . '/app/site/foot.php' ?>
</div></body></html>
