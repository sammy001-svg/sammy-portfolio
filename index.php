<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/site/art.php';
boot();
$live = fn(string $t, string $order = 'sort, id') => rows("SELECT * FROM {{$t}} WHERE live=1 ORDER BY $order");
$services = $live('services');
$projects = $live('projects', 'sort, id DESC');
$clients = $live('clients');
$quotes = $live('testimonials');
$resume = $live('experience');
$skills = rows('SELECT * FROM {skills} ORDER BY kind, sort, id');
$posts = setting('show_blog') === '1' ? rows('SELECT * FROM {posts} WHERE live=1 AND published_on<=? ORDER BY published_on DESC, id DESC LIMIT 30', [date('Y-m-d')]) : [];
require ROOT . '/app/site/common.php';
$tabs = ['about' => 'About', 'resume' => 'Resume', 'work' => 'Work'] + ($posts ? ['blog' => 'Blog'] : []) + ['contact' => 'Contact'];
$cats = array_values(array_unique(array_column($projects, 'category')));
[$pageTitle, $pageDesc, $pagePath, $ogImage] = [setting('seo_title', $name), setting('seo_desc'), '', ''];
$schema = fn(string $url) => [['@type' => 'ProfilePage', '@id' => "$url/#page", 'url' => "$url/", 'name' => $pageTitle, 'isPartOf' => ['@id' => "$url/#website"], 'mainEntity' => ['@id' => "$url/#person"], 'inLanguage' => 'en']];
$pageOf = fn(string $kind, array $x) => isset($x['slug']) && item_ready($kind, $x) ? page_link($kind, $x['slug']) : '';
$sent = $_GET['sent'] ?? '';
$tabIcons = ['about' => 'user', 'resume' => 'file-text', 'work' => 'briefcase', 'blog' => 'pencil', 'contact' => 'message-square'];
$pages = array_filter(['links' => live_rows('links') ? ['Links', 'link'] : null, 'cards' => live_rows('cards') ? ['Cards', 'id-card'] : null]);
require ROOT . '/app/site/head.php';
?>
<body>
<a class="skip" href="#panels">Skip to content</a>
<?php require ROOT . '/app/site/banner.php' ?>

<div class="wrap">
<?php require ROOT . '/app/site/idcard.php' ?>

<div class="body">
<nav class="tabs" aria-label="Sections"><?php foreach ($tabs as $k => $l): ?><a href="#<?= $k ?>" data-tab="<?= $k ?>"><?= icon($tabIcons[$k]) ?><span><?= $l ?></span></a><?php endforeach; foreach ($pages as $k => [$l, $i]): ?><a href="<?= e(page_link($k)) ?>"><?= icon($i) ?><span><?= $l ?></span></a><?php endforeach ?></nav>
<main id="panels" class="panels" tabindex="-1">

<section id="about" class="panel"><div class="about<?= setting('about_image') ? '' : ' solo' ?>">
<?php if (setting('about_image')): ?><div class="portrait"><img src="uploads/<?= e(setting('about_image')) ?>" alt="Portrait of <?= e($name) ?>"></div><?php endif ?>
<div><p class="kicker"><?= e(setting('about_kicker')) ?></p><h2><?= e(setting('about_title')) ?></h2><div class="prose"><?= rich(setting('about_text')) ?></div>
<ul class="ticks"><?php foreach (lines(setting('about_points')) as $x): ?><li><?= icon('check') . e($x) ?></li><?php endforeach ?></ul>
<div class="links"><?php if (setting('cv')): ?><a class="btn" href="uploads/<?= e(setting('cv')) ?>" download="<?= e(slugify($name)) ?>-cv.pdf"><?= icon('download') ?>Download my CV</a><?php endif ?><a class="btn" href="#work"><?= icon('briefcase') ?>See my work</a></div></div>
<?php if ($st = lines(setting('stats'))): ?><dl class="stats"><?php foreach ($st as $x): [$n, $l] = array_pad(array_map('trim', explode('|', $x, 2)), 2, ''); ?><div><dd><?= e($n) ?></dd><dt><?= e($l) ?></dt></div><?php endforeach ?></dl><?php endif ?>
</div>
<?php if ($services): ?><h3 class="mid">What I am doing</h3><div class="grid two"><?php foreach ($services as $x): ?><article class="box svc"><span class="ico"><?= icon($x['icon']) ?></span><h4><?php if ($u = $pageOf('service', $x)): ?><a href="<?= e($u) ?>"><?= e($x['title']) ?></a><?php else: echo e($x['title']); endif ?></h4><p><?= e($x['summary']) ?></p><?php if ($u): ?><span class="rd" aria-hidden="true">Read more<?= icon('arrow-right') ?></span><?php endif ?></article><?php endforeach ?></div><?php endif ?>
<?php if ($clients): ?><h3 class="mid">Clients</h3><ul class="clients"><?php foreach ($clients as $x): $in = ($x['logo'] ? '<img loading="lazy" src="uploads/' . e($x['logo']) . '" alt="">' : '') . '<span>' . e($x['name']) . '</span>'; $u = safe_url($x['link']); ?><li><?= $u ? '<a href="' . e($u) . '" target="_blank" rel="noopener">' . $in . '</a>' : "<div>$in</div>" ?></li><?php endforeach ?></ul><?php endif ?>
<?php if ($quotes): ?><h3 class="mid">What clients say</h3><div class="grid two"><?php foreach ($quotes as $x): ?><figure class="box quote"><blockquote><?= nl2br(e($x['quote'])) ?></blockquote><figcaption><?php if ($x['photo']): ?><img loading="lazy" src="uploads/<?= e($x['photo']) ?>" alt=""><?php endif ?><span><b><?= e($x['name']) ?></b><?= e($x['role']) ?></span></figcaption></figure><?php endforeach ?></div><?php endif ?>
</section>

<section id="resume" class="panel"><h2>Resume</h2>
<?php foreach (['job' => 'Work experience', 'edu' => 'Education and training'] as $kind => $label): $set = array_filter($resume, fn($x) => $x['kind'] === $kind); if (!$set) continue; ?><h3><?= $label ?></h3><ol class="line"><?php foreach ($set as $x): ?><li><p class="when"><?= e($x['period']) ?></p><div class="box"><h4><?= e($x['title']) ?></h4><p class="where"><?= e($x['place']) ?></p><?= rich($x['summary']) ?></div></li><?php endforeach ?></ol><?php endforeach ?>
<?php if ($skills): ?><div class="grid two skills"><?php foreach (['dev' => 'Development', 'design' => 'Design'] as $kind => $label): $set = array_filter($skills, fn($x) => $x['kind'] === $kind); if (!$set) continue; ?><div><h3><?= $label ?></h3><?php foreach ($set as $x): ?><div class="skill"><p><span><?= e($x['name']) ?></span><span><?= (int) $x['level'] ?>%</span></p><div class="track"><span style="width:<?= min(100, (int) $x['level']) ?>%"></span></div></div><?php endforeach ?></div><?php endforeach ?></div><?php endif ?>
</section>

<section id="work" class="panel"><h2><?= e(setting('work_title')) ?></h2>
<?php if ($projects): ?><p class="lead"><?= e(setting('work_intro')) ?></p>
<?php if (count($cats) > 1): ?><div class="filters" role="group" aria-label="Filter projects"><button aria-pressed="true" data-cat="">All</button><?php foreach ($cats as $c): ?><button aria-pressed="false" data-cat="<?= e($c) ?>"><?= e($c) ?></button><?php endforeach ?></div><?php endif ?>
<div class="grid three"><?php foreach ($projects as $x): ?><article class="card" data-cat="<?= e($x['category']) ?>"><a class="open" href="<?= e($pageOf('project', $x) ?: '#work') ?>"><span class="shot"><?= $x['image'] ? '<img loading="lazy" src="uploads/' . e($x['image']) . '" alt="' . e($x['title']) . '">' : art($x['category']) ?></span><span class="cat"><?= e($x['category']) ?></span><span class="ttl"><?= e($x['title']) ?></span></a></article><?php endforeach ?></div>
<?php else: ?><p class="lead">Choose the kind of work you need and I will send you samples on WhatsApp.</p><div class="grid three pair"><?php foreach ($services as $x): ?><article class="card"><a class="open" href="<?= $phones ? e(wa(reset($phones)[0], "Hello $name, please share samples of your work in " . strtolower($x['title']) . '.')) : '#contact' ?>"<?= $phones ? ' target="_blank" rel="noopener"' : '' ?>><span class="shot"><?= art($x['icon']) ?></span><span class="cat">Ask for samples</span><span class="ttl"><?= e($x['title']) ?></span></a></article><?php endforeach ?></div><?php endif ?>
</section>

<?php if ($posts): ?><section id="blog" class="panel"><h2>Blog</h2><div class="grid three"><?php foreach ($posts as $x): ?><article class="card"><a class="open" href="<?= e(page_link('post', $x['slug'])) ?>"><span class="shot"><?= $x['image'] ? '<img loading="lazy" src="uploads/' . e($x['image']) . '" alt="' . e($x['title']) . '">' : art('palette') ?></span><span class="cat"><?= e(($x['topic'] ?? '') ?: d($x['published_on'])) ?></span><span class="ttl"><?= e($x['title']) ?></span></a></article><?php endforeach ?></div></section><?php endif ?>

<section id="contact" class="panel"><h2><?= e(setting('contact_title')) ?></h2><p class="lead"><?= e(setting('contact_text')) ?></p>
<div class="talk"><aside class="box me"><div class="pic"><?= setting('photo') ? '<img src="uploads/' . e(setting('photo')) . '" alt="">' : '<span class="city"></span>' . $mark ?></div>
<h3><?= e($name) ?></h3><p class="where"><?= e(setting('company') ? 'CEO, ' . setting('company') : ($roles[0] ?? '')) ?></p>
<ul><?php foreach ($phones as [$n, $l]): ?><li><a href="<?= e(wa($n, $hello)) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?><span><?= e($l ?: 'WhatsApp') ?><b><?= e($n) ?></b></span></a><a class="key" href="tel:<?= e(preg_replace('/[^\d+]/', '', $n)) ?>" aria-label="Call <?= e($n) ?>"><?= icon('phone') ?></a></li><?php endforeach ?>
<?php if (setting('email')): ?><li><a href="mailto:<?= e(setting('email')) ?>"><?= icon('mail') ?><span>Email<b><?= e(setting('email')) ?></b></span></a></li><?php endif ?>
<?php if (setting('location')): ?><li><p><?= icon('map-pin') ?><span>Location<b><?= e(setting('location')) ?></b></span></p></li><?php endif ?></ul><?php if (book_on()): ?><a class="btn fill callme" href="<?= page_link('book') ?>"><?= icon('calendar-clock') ?>Book a call</a><?php endif ?></aside>
<form id="message" class="msg" method="post" action="contact.php"><p class="note" role="status"><?= $sent === '1' ? 'Message sent. I will get back to you soon.' : ($sent === '0' ? 'Your message was not sent. Check the form and try again.' : '') ?></p>
<label>Your name<input name="name" required maxlength="120" autocomplete="name"></label><label>Phone or WhatsApp<input name="phone" type="tel" maxlength="60" autocomplete="tel"></label>
<label>Email<input name="email" type="email" maxlength="190" autocomplete="email"></label><label>Subject<input name="subject" maxlength="190"></label>
<label class="wide">Your message<textarea name="body" rows="7" required maxlength="5000"></textarea></label>
<label class="trap" aria-hidden="true">Leave this empty<input name="website" tabindex="-1" autocomplete="off"></label>
<button class="btn fill"><?= icon('send') ?>Send message</button></form></div></section>
</main></div>
<footer class="foot"><?= $mark ?><strong><?= e($name) ?></strong><p><?= e(setting('footer')) ?></p><p>© <?= date('Y') ?> <?= e(setting('company') ?: $name) ?></p><p class="fl"><?php if (book_on()): ?><a href="<?= page_link('book') ?>">Book a call</a><?php endif ?><a href="<?= page_link('updates') ?>">Get my updates</a><a href="<?= page_link('site-map') ?>">Site map</a></p><button class="btn" data-install hidden><?= icon('download') ?>Install as an app</button><p data-install-help hidden>Tap <b>Share</b> in Safari, then <b>Add to Home Screen</b>.</p></footer>
</div>
<?php if ($main): ?><a class="float" href="<?= e($main) ?>" target="_blank" rel="noopener" aria-label="Chat on WhatsApp"><?= icon('whatsapp') ?></a><?php endif ?>
</body></html>
