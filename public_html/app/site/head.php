<?php
/** Needs $pageTitle, $pageDesc, $pagePath, $ogImage. Optional: $ogKind and $ogSlug (whose picture), $ogType, $schema, $private, $base. */
if (empty($noCount)) count_visit($countAs ?? $pagePath, $pageTitle);
$lg = lang(); $kindHere = $meta['kind'] ?? '';
if ($lg !== 'en') {
    if (isset(PAGE_KINDS[$kindHere])) { $lm = item_meta($kindHere, tt_item($x)); $pageTitle = $lm['title']; $pageDesc = $lm['desc']; }
    ob_start('translate_page');
}
header('Vary: Cookie');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; frame-ancestors 'self'; form-action 'self'; base-uri 'self'; object-src 'none'");
$accent = preg_match('/^#[0-9a-f]{6}$/i', setting('accent')) ? setting('accent') : '#ff014f';
$site = base_url();
$name = setting('name');
$here = "$site/$pagePath"; $langAt = fn(string $l) => $l === 'en' ? $here : $here . (str_contains($pagePath, '?') ? '&' : '?') . "lang=$l";
$v = fn(string $f) => $f . '?v=' . @filemtime(ROOT . '/' . $f);
[$pic, $pw, $ph] = share_picture($ogKind ?? 'home', $ogSlug ?? '', $ogImage);
$x_user = preg_match('~(?:x|twitter)\.com/@?(\w{1,20})~i', setting('x'), $xm) ? '@' . $xm[1] : '';
?><!doctype html>
<html lang="<?= $lg ?>" dir="<?= $lg === 'ar' ? 'rtl' : 'ltr' ?>" data-theme="<?= setting('theme') === 'light' ? 'light' : 'dark' ?>" style="--accent:<?= $accent ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<?php if (!empty($base)): ?><base href="<?= e("$site/") ?>"><?php endif ?>
<title><?= e($pageTitle) ?></title>
<?php if ($pageDesc !== ''): ?><meta name="description" content="<?= e($pageDesc) ?>"><?php endif ?>
<meta name="robots" content="<?= empty($private) ? 'index,follow,max-image-preview:large,max-snippet:-1' : 'noindex,nofollow' ?>"><meta name="author" content="<?= e($name) ?>">
<?php if (empty($private)): ?><link rel="canonical" href="<?= e($langAt($lg)) ?>"><meta property="og:url" content="<?= e($langAt($lg)) ?>"><?php if (count(langs_on()) > 1): foreach (langs_on() as $lx): ?><link rel="alternate" hreflang="<?= $lx ?>" href="<?= e($langAt($lx)) ?>"><?php endforeach ?><link rel="alternate" hreflang="x-default" href="<?= e($here) ?>"><?php endif; endif ?>
<meta property="og:type" content="<?= $ogType ?? 'website' ?>"><meta property="og:site_name" content="<?= e($name) ?>"><meta property="og:locale" content="<?= ['en' => 'en_GB', 'sw' => 'sw_KE', 'ar' => 'ar_QA'][$lg] ?>"><meta property="og:title" content="<?= e($pageTitle) ?>"><meta property="og:description" content="<?= e($pageDesc) ?>">
<meta property="og:image" content="<?= e($pic) ?>"><meta property="og:image:width" content="<?= $pw ?>"><meta property="og:image:height" content="<?= $ph ?>"><meta property="og:image:alt" content="<?= e($pageTitle) ?>">
<?php if (($ogType ?? '') === 'article'): ?><meta property="article:published_time" content="<?= e($x['published_on']) ?>"><meta property="article:author" content="<?= e($name) ?>"><?php endif ?>
<meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="<?= e($pageTitle) ?>"><meta name="twitter:description" content="<?= e($pageDesc) ?>"><meta name="twitter:image" content="<?= e($pic) ?>"><?php if ($x_user): ?><meta name="twitter:creator" content="<?= e($x_user) ?>"><?php endif ?>
<?php if (setting('google_verify')): ?><meta name="google-site-verification" content="<?= e(setting('google_verify')) ?>"><?php endif; if (setting('bing_verify')): ?><meta name="msvalidate.01" content="<?= e(setting('bing_verify')) ?>"><?php endif ?>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml"><link rel="icon" href="assets/icons/site-192.png" sizes="192x192" type="image/png">
<link rel="manifest" href="manifest.php"><link rel="apple-touch-icon" href="assets/icons/site-180.png"><meta name="theme-color" content="#1b1d21" data-dark="#1b1d21" data-light="#e9ecf1">
<link rel="preload" href="assets/fonts/montserrat.woff2" as="font" type="font/woff2" crossorigin>
<?= js_words() ?>
<link rel="stylesheet" href="<?= $v('assets/css/site.css') ?>"><script src="<?= $v('assets/js/theme.js') ?>"></script><script src="<?= $v('assets/js/site.js') ?>" defer></script><script src="<?= $v('assets/js/shop.js') ?>" defer></script><script src="<?= $v('assets/js/app.js') ?>" defer></script>
<?php if (empty($private)): ?><script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', '@graph' => array_merge(graph_base($site), isset($schema) ? $schema($site, $here, $pic) : [])], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script><?php endif ?>
</head>
