<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require ROOT . '/app/card.php';
boot();
require ROOT . '/app/site/common.php';
$all = live_rows('cards');
$want = is_string($_GET['c'] ?? null) ? $_GET['c'] : '';
$one = null;
foreach ($all as $x) if ($want !== '' && $x['slug'] === $want) $one = $x;
if ($want !== '' && !$one) http_response_code(404);
$home = base_url() . '/';
$cards = $one ? [$one] : ($want !== '' ? [] : $all);
if (count($cards) === 1) $one = $cards[0];
$path = $one && $want !== '' ? page_link('cards', $one['slug']) : page_link('cards');
$who = $one ? $one['name'] : $name;
$ogKind = 'cards'; $cm = $one ? cards_meta($one) : null;
if ($want !== '' && !$one) $private = true;
[$pageTitle, $pageDesc, $pagePath, $ogImage] = $one ? [$cm['title'], $cm['desc'], $cm['path'], $cm['image']] : ["$name | Digital cards", 'My business cards. Save my contact or download a card.', $path, $cards[0]['shot'] ?? ''];
$share = [$home . ($one ? page_link('cards', $one['slug']) : $path), $one ? 'Share this card' : 'Share my cards', $one ? trim($one['name'] . ', ' . implode(', ', array_filter([$one['job'], $one['company']])), ', ') : "$name: my business cards"];
$file = $one ? $home . 'vcard.php?c=' . $one['slug'] : '';
$face = $one && $one['photo'] !== '' ? $one['photo'] : (!$one || $one['name'] === $name ? setting('photo') : '');
$sub = $one ? implode(', ', array_filter([$one['job'], $one['company']])) : ($roles[0] ?? '');
require ROOT . '/app/site/head.php';
/** Buttons that call, write to or find the person. */
$ways = function (array $c): string {
    $h = ''; $n = fn($p) => preg_replace('/[^\d+]/', '', $p);
    foreach ([['phone', 'phone', 'Call', fn($v) => 'tel:' . $n($v)], ['whatsapp', 'whatsapp', 'WhatsApp', fn($v) => wa($v)], ['email', 'mail', 'Email', fn($v) => "mailto:$v"], ['website', 'globe', 'Website', fn($v) => safe_url($v)], ['address', 'map-pin', 'Map', fn($v) => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($v)]] as [$f, $i, $l, $to])
        if ($c[$f] !== '') { $u = $to($c[$f]); $h .= '<a href="' . e($u) . '"' . (str_starts_with($u, 'http') ? ' target="_blank" rel="noopener"' : '') . '><span class="key">' . icon($i) . '</span>' . $l . '</a>'; }
    return $h ? "<div class=\"ways\">$h</div>" : '';
};
?>
<body>
<a class="skip" href="#list">Skip to the card</a>
<?php require ROOT . '/app/site/banner.php' ?>
<div class="wrap slim">
<header class="id solo-id">
<div class="face"><?php if ($face): ?><img src="uploads/<?= e($face) ?>" alt="<?= e($who) ?>" width="200" height="200"><?php elseif ($who === $name): echo $mark; else: ?><span class="initial"><?= e(mb_strtoupper(mb_substr($who, 0, 1))) ?></span><?php endif ?></div>
<div class="who"><h1><?= e($who) ?></h1><p class="role"><?= e($sub) ?></p>
<div class="links"><?php if ($one): ?><a class="btn fill" href="vcard.php?c=<?= e($one['slug']) ?>"><?= icon('user') ?>Save contact</a><?php endif ?><button class="btn<?= $one ? '' : ' fill' ?>" data-open="share" aria-haspopup="dialog"><?= icon('share-2') ?>Share</button><a class="btn" href="./"><?= icon('house') ?>Website</a></div></div>
<?= lang_picker() ?><button class="key theme" data-theme-toggle aria-label="Switch between dark and light"><?= icon('sun') ?></button>
</header>
<main id="list" tabindex="-1" class="deck">
<?php if (!$cards): ?><p class="lead mid"><?= $want !== '' ? 'This card is not available any more.' : 'My digital cards will be here soon.' ?></p><?php endif ?>
<?php foreach ($cards as $c): $link = $home . page_link('cards', $c['slug']); ?>
<section class="panels bc" data-card="<?= e(slugify($c['name'] . ' ' . $c['company'])) ?>-card" aria-label="Business card of <?= e($c['name']) ?>">
<?php if (!$one): ?><div class="bc-h"><div><h2><?= e($c['company'] ?: $c['name']) ?></h2><p><?= e(implode(', ', array_filter([$c['name'], $c['job']]))) ?></p></div><a class="btn" href="<?= e(page_link('cards', $c['slug'])) ?>"><?= icon('share-2') ?>Open and share</a></div><?php endif ?>
<?= $one ? $ways($c) : '' ?>
<div class="faces"><figure><?= card_svg($c, 'front', $link) ?><figcaption>Front side</figcaption></figure><figure><?= card_svg($c, 'back', $link) ?><figcaption>Back side</figcaption></figure></div>
<div class="get"><?php if (!$one): ?><a class="btn fill" href="vcard.php?c=<?= e($c['slug']) ?>"><?= icon('user') ?>Save contact</a><?php endif ?>
<button class="btn<?= $one ? ' fill' : '' ?>" data-dl="pdf"><?= icon('download') ?>Front and back, PDF</button><button class="btn" data-dl="front"><?= icon('images') ?>Front image</button><button class="btn" data-dl="back"><?= icon('images') ?>Back image</button></div>
<p class="note" role="status"></p>
</section>
<?php endforeach ?>
<?php if ($want !== '' && count($all) > ($one ? 1 : 0)): ?><p class="mid"><a class="btn" href="<?= e(page_link('cards')) ?>"><?= icon('id-card') ?>See all my cards</a></p><?php endif ?>
</main>
<footer class="foot"><?= $mark ?><strong><?= e($name) ?></strong><p><?= e(setting('footer')) ?></p></footer>
</div>
<?php require ROOT . '/app/site/share.php' ?>
<script src="<?= $v('assets/js/card.js') ?>" defer></script>
</body></html>
