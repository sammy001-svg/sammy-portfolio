<?php
$pages = site_pages(); $url = base_url(); $live = site_is_public(); $map = "$url/" . page_link('sitemap.xml');
$has = fn(string $k) => count(array_filter($pages, fn($p) => $p['kind'] === $k));
$t = mb_strlen(setting('seo_title')); $ds = mb_strlen(setting('seo_desc')); $svc = (int) val('SELECT COUNT(*) FROM {services} WHERE live=1');
$todo = [
    ['Website address set to your domain', $live, '?p=site&a=edit&g=6'], ['Address starts with https', str_starts_with($url, 'https://'), '?p=site&a=edit&g=6'],
    ['Home page title of 30 to 62 letters', $t >= 30 && $t <= 62, '?p=site&a=edit&g=6'], ['Home page description of 70 to 160 letters', $ds >= 70 && $ds <= 160, '?p=site&a=edit&g=6'],
    ['Confirmed in Google Search Console', setting('google_verify') !== '', '?p=site&a=edit&g=6'], ['A page for every service', $svc > 0 && $has('service') >= $svc, '?p=services'],
    ['At least 3 projects with details', $has('project') >= 3, '?p=projects'], ['At least one blog article', $has('post') > 0, '?p=posts'],
    ['Profile photo', setting('photo') !== '', '?p=site&a=edit&g=0'], ['At least one social profile', (bool) array_filter(['facebook', 'instagram', 'linkedin', 'github', 'x', 'youtube', 'tiktok', 'behance', 'dribbble'], fn($k) => setting($k) !== ''), '?p=site&a=edit&g=3'],
];
$ok = count(array_filter($todo, fn($x) => $x[1])); $li = '';
foreach ($todo as [$l, $d, $u]) $li .= '<li class="' . ($d ? 'ok' : '') . '">' . icon($d ? 'circle-check' : 'plus') . ($d ? '<span>' . e($l) . '</span>' : '<a href="' . e($u) . '">' . e($l) . '</a>') . '</li>';
$edit = fn(array $p) => match ($p['kind']) { 'service', 'product', 'project', 'post', 'card' => '?p=' . (PAGE_KINDS[$p['kind']] ?? 'cards') . "&a=edit&id={$p['id']}", 'home' => '?p=site&a=edit&g=6', 'services', 'products' => "?p={$p['kind']}", default => '' };
$shot = function (array $p): string { [$k, $s] = $p['kind'] === 'card' ? ['cards', ''] : [$p['kind'], isset(PAGE_KINDS[$p['kind']]) ? preg_replace('~^(service|product|project|blog)-|^.*\?s=~', '', $p['path']) : '']; return share_picture($k, $s, $p['image'])[0]; };
?>
<div class="head"><?= head_tile() ?><div class="ht"><h1>Search engines</h1><p class="muted">How your website looks in Google and when a link is shared.</p></div><div class="actions"><a class="btn primary" href="?p=site&amp;a=edit&amp;g=6"><?= icon('pencil') ?>Edit titles and pictures</a></div></div>
<div class="dash">
<?= card('Search checklist', '<div class="progress">' . meter($ok / count($todo) * 100) . "<small>$ok of " . count($todo) . '</small></div><ul class="checks2">' . $li . '</ul>', 'w4') ?>
<section class="card w8"><header><h2>Get found</h2></header><ol class="found">
<li><b>Send Google your site map</b><p>Open Google Search Console, add your domain, then paste this address under Sitemaps.</p><div class="copyrow"><code><?= e($map) ?></code><button type="button" class="btn" data-copy="<?= e($map) ?>"><?= icon('copy') ?><span>Copy</span></button><a class="btn" href="../<?= e(page_link('sitemap.xml')) ?>" target="_blank"><?= icon('external-link') ?>Open</a><a class="btn" href="https://search.google.com/search-console" target="_blank" rel="noopener">Search Console</a></div></li>
<li><b>Tell Bing about your pages</b><p>Sends the addresses of your public pages to Bing, Yandex and other search engines. Do it after you publish something new.<?= setting('indexnow_last') ? ' Last sent ' . d(setting('indexnow_last'), 'j M Y') . '.' : '' ?></p><?= $live ? post_button('?p=seo&a=ping', 'Send my pages', 'send', 'btn') : '<p class="muted">Ready once the website is on your domain.</p>' ?></li>
<li><b>Create a Google Business Profile</b><p>It is free, and it is what shows you on the map when people nearby search for a web developer or designer.</p><a class="btn" href="https://business.google.com/create" target="_blank" rel="noopener"><?= icon('map-pin') ?>Open Google Business</a></li></ol></section>
<section class="card w12"><header><h2>Your pages</h2><span class="muted"><?= count($pages) ?> in the site map</span></header><ul class="serp"><?php foreach ($pages as $p): $u = "$url/{$p['path']}"; $e = $edit($p); $tl = mb_strlen($p['title']); $dl = mb_strlen($p['desc']); ?>
<li><img src="<?= e($shot($p)) ?>" alt="" loading="lazy" width="200" height="105"><div><small><?= e(preg_replace('~^https?://~', '', $u)) ?></small><b><?= e($p['title']) ?></b><p><?= e($p['desc'] ?: 'No description yet.') ?></p><?= ($tl > 62 ? badge('Title may be cut', 'warn') : '') . ($dl > 165 ? badge('Description may be cut', 'warn') : ($dl < 50 ? badge('Short description', 'warn') : '')) ?></div>
<span class="acts"><?php if ($e): ?><a class="btn" href="<?= e($e) ?>"><?= icon('pencil') ?>Edit</a><?php endif ?><a class="btn icon-only" href="../<?= e($p['path']) ?>" target="_blank" aria-label="Open <?= e($p['name']) ?>" title="Open"><?= icon('external-link') ?></a></span></li><?php endforeach ?></ul></section>
</div>
