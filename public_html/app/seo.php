<?php
/** What search engines and chat apps are told: titles, descriptions, pictures, structured data and the list of pages. */

const PAGE_KINDS = ['service' => 'services', 'product' => 'products', 'project' => 'projects', 'post' => 'posts'];

/** Text without its formatting marks. */
function plain(string $s): string
{
    $s = preg_replace(['~\[([^\]\n]+)\]\([^)\s]+\)~', '/^#+\s*/m', '/^\s*[-*]\s+/m', '/\*+/'], ['$1', '', '', ''], $s);
    return trim(preg_replace('/\s+/u', ' ', $s));
}

/** A description that ends at a whole word and fits in a search result. */
function snippet(string $s, int $max = 158): string
{
    $s = plain($s);
    if (mb_strlen($s) <= $max) return $s;
    $s = mb_substr($s, 0, $max);
    return rtrim(mb_substr($s, 0, mb_strrpos($s, ' ') ?: $max), ' ,.;:-–') . '…';
}

/** The fullest title that still fits in a search result. */
function fit_title(string ...$tries): string
{
    foreach ($tries as $t) if (mb_strlen($t) <= 62) return $t;
    return end($tries);
}

/** A record with a page of its own that visitors can open. */
function item_ready(string $kind, array $x): bool
{
    if (!$x['live'] || $x['slug'] === '') return false;
    return $kind === 'post' ? setting('show_blog') === '1' && $x['published_on'] && $x['published_on'] <= date('Y-m-d') : true;
}
function find_item(string $kind, string $slug): ?array
{
    try { $x = row('SELECT * FROM {' . PAGE_KINDS[$kind] . '} WHERE slug=? LIMIT 1', [$slug]); } catch (PDOException) { return null; } // before the first visit to the office after an update
    return $x && item_ready($kind, $x) ? $x : null;
}

/** @return array{title:string,desc:string,path:string,image:string,changed:string,name:string,kind:string,id:int} */
function item_meta(string $kind, array $x): array
{
    $me = setting('name'); $in = setting('location') !== '' ? ' in ' . setting('location') : '';
    $about = $kind === 'post' ? ($x['excerpt'] ?: $x['body']) : ($x['summary'] ?: $x['body']);
    if (mb_strlen(plain($about)) < 80 && plain($about) !== plain($x['body'])) $about = rtrim(plain($about), ' .') . '. ' . plain(preg_replace('/^#+.*$/m', '', $x['body'])); // a very short summary is filled up from the page
    if (trim($about) === '') $about = $x['title'] . ", from $me" . ($kind === 'project' ? '.' : '. Ask for a price and get a quotation.');
    $extra = ['service' => 'Ask for a quote on WhatsApp.', 'product' => 'Give your budget and ask for a quotation.'][$kind] ?? ''; $extra = $extra ? ' ' . tt($extra) : ''; $in = $in ? ' ' . tt(trim($in)) : '';
    $auto = snippet($about); if ($extra && mb_strlen($auto . $extra) <= 158) $auto .= $extra;
    return ['kind' => $kind, 'id' => (int) $x['id'], 'name' => $x['title'], 'path' => page_link($kind, $x['slug']), 'image' => $x['image'] ?? '',
        'title' => $x['seo_title'] ?: ($kind === 'service' ? fit_title("{$x['title']}$in | $me", "{$x['title']}$in", "{$x['title']} | $me", $x['title']) : fit_title("{$x['title']} | $me", $x['title'])),
        'desc' => $x['seo_desc'] ?: $auto, 'changed' => substr($x['updated_at'], 0, 10)];
}

function cards_meta(array $c): array
{
    $job = implode(', ', array_filter([$c['job'], $c['company']]));
    return ['kind' => 'card', 'id' => (int) $c['id'], 'name' => $c['name'] . ', digital card', 'path' => page_link('cards', $c['slug']), 'image' => $c['shot'], 'title' => fit_title(implode(', ', array_filter([$c['name'], $job])) . ' | Digital card', $c['name'] . ' | Digital card'),
        'desc' => snippet(($job ? "$job. " : '') . 'Save my contact to your phone, call, chat on WhatsApp or download my business card.'), 'changed' => ''];
}

/** Every page search engines should know, in one place: used by the sitemaps, the office and the message to Bing. */
function site_pages(): array
{
    $me = setting('name'); $p = []; $last = setting('site_saved');
    foreach (PAGE_KINDS as $kind => $t) {
        try { $all = rows("SELECT * FROM {{$t}} WHERE live=1 ORDER BY " . ($kind === 'post' ? 'published_on DESC, id DESC' : 'sort, id')); } catch (PDOException) { $all = []; }
        foreach ($all as $x) { $last = max($last, substr($x['updated_at'] ?? '', 0, 10)); if (isset($x['slug']) && item_ready($kind, $x) && trim($x['body'] . ($x['summary'] ?? '')) !== '') $p[] = item_meta($kind, $x); }
    }
    foreach (['service', 'product'] as $k) if ($n = count(array_filter($p, fn($x) => $x['kind'] === $k))) $p[] = catalog_meta($k, $n);
    $o = fn(string $k, string $n, string $path, string $t, string $d, string $c = '') => ['kind' => $k, 'id' => 0, 'name' => $n, 'path' => $path, 'title' => $t, 'desc' => $d, 'image' => '', 'changed' => $c];
    array_unshift($p, $o('home', 'Home', '', setting('seo_title', $me), setting('seo_desc'), $last));
    try {
        if (book_on()) $p[] = $o('book', 'Book a call', page_link('book'), "Book a call | $me", "Choose a day and time to talk with $me about your website, software or design project.");
        if (val('SELECT COUNT(*) FROM {links} WHERE live=1')) $p[] = links_meta();
        $cards = rows('SELECT * FROM {cards} WHERE live=1 ORDER BY sort, id');
        if (count($cards) > 1) $p[] = $o('cards', 'Digital cards', page_link('cards'), "$me | Digital cards", 'My business cards. Save my contact or download a card.');
        foreach ($cards as $c) $p[] = cards_meta($c);
    } catch (PDOException) { }
    return $p;
}
function catalog_meta(string $kind, int $n): array
{
    $me = setting('name'); $t = PAGE_KINDS[$kind]; $in = setting('location') !== '' ? ' in ' . setting('location') : '';
    try { $c = array_column(rows("SELECT category FROM {{$t}} WHERE live=1 AND category<>'' GROUP BY category ORDER BY MIN(sort), category LIMIT 4"), 'category'); } catch (PDOException) { $c = []; }
    return ['kind' => $t, 'id' => 0, 'name' => 'All ' . $t, 'path' => page_link($t), 'image' => '', 'changed' => '', 'title' => fit_title(ucfirst($t) . "$in | $me", ucfirst($t) . " | $me"),
        'desc' => snippet(($c ? implode(', ', $c) : ucfirst($t)) . " by $me$in. See what is included, compare prices, give your budget and ask for a quotation.")];
}
function links_meta(): array
{
    return ['kind' => 'links', 'id' => 0, 'name' => 'Links', 'path' => page_link('links'), 'title' => fit_title(setting('name') . ' | All my links'), 'image' => '', 'changed' => '',
        'desc' => snippet('All my links in one place: WhatsApp, website, business card and social pages of ' . setting('name') . ', ' . implode(', ', array_slice(lines(setting('roles')), 0, 2)) . '.')];
}

// ---------- Pictures shown when a link is shared ----------

/** What the made picture says. */
function picture_text(string $kind, string $slug): ?array
{
    if (isset(PAGE_KINDS[$kind])) { $x = find_item($kind, $slug); return $x ? [$x['title'], ['service' => 'Service', 'product' => 'Product', 'project' => 'My work', 'post' => 'Blog'][$kind]] : null; }
    return ['home' => [setting('name'), ''], 'links' => ['All my links', ''], 'cards' => ['My digital cards', ''], 'services' => ['My services', 'Marketplace'], 'products' => ['My products', 'Marketplace']][$kind] ?? null;
}
function picture_mark(string $kind, string $slug): string
{
    return substr(md5(json_encode([picture_text($kind, $slug), setting('name'), setting('roles'), setting('phone1'), setting('phone2'), setting('photo'), setting('accent'), 4])), 0, 10);
}
/** @return array{0:string,1:int,2:int} address, width and height of the picture for a page */
function share_picture(string $kind, string $slug, string $image): array
{
    if (!$image && !isset(PAGE_KINDS[$kind])) $image = setting('og_image');
    if ($image && ($s = @getimagesize(ROOT . "/uploads/$image"))) return [base_url() . "/uploads/$image", $s[0], $s[1]];
    $short = (bool) preg_match('/apache|litespeed/i', $_SERVER['SERVER_SOFTWARE'] ?? '');
    $n = $kind . ($slug !== '' ? "-$slug" : '');
    return [base_url() . ($short ? "/og-$n.jpg?v=" : "/og.php?k=$n&v=") . picture_mark($kind, $slug), 1200, 630];
}

// ---------- Structured data ----------

/** The person, the company and the website, as every page describes them. */
function graph_base(string $url): array
{
    $co = setting('company'); $places = array_values(array_filter(array_map('trim', preg_split('/,| and |&/', setting('location')))));
    $area = array_map(fn($p) => ['@type' => 'Place', 'name' => $p], $places);
    $social = []; foreach (['facebook', 'instagram', 'linkedin', 'github', 'x', 'youtube', 'tiktok', 'behance', 'dribbble'] as $s) if ($u = safe_url(setting($s))) $social[] = $u;
    $tel = array_values(array_filter([setting('phone1'), setting('phone2')]));
    $skills = array_column(rows('SELECT name FROM {skills} ORDER BY kind, sort, id LIMIT 12'), 'name');
    $g = [array_filter(['@type' => 'Person', '@id' => "$url/#person", 'name' => setting('name'), 'url' => "$url/", 'jobTitle' => lines(setting('roles')), 'description' => setting('seo_desc'), 'image' => setting('photo') ? "$url/uploads/" . setting('photo') : null,
        'telephone' => $tel, 'email' => setting('email') ?: null, 'knowsAbout' => $skills, 'workLocation' => $area, 'worksFor' => $co ? ['@id' => "$url/#company"] : null, 'sameAs' => $social])];
    if ($co) $g[] = array_filter(['@type' => 'Organization', '@id' => "$url/#company", 'name' => $co, 'areaServed' => $area, 'employee' => ['@id' => "$url/#person"],
        'contactPoint' => array_map(fn($t) => ['@type' => 'ContactPoint', 'telephone' => $t, 'contactType' => 'sales', 'availableLanguage' => 'en'], $tel)]);
    $g[] = ['@type' => 'WebSite', '@id' => "$url/#website", 'url' => "$url/", 'name' => setting('name'), 'description' => setting('seo_desc'), 'inLanguage' => 'en', 'publisher' => ['@id' => "$url/#person"]];
    return $g;
}
/** Home, section, page: the path Google shows above a result. */
function graph_trail(string $url, array $steps): array
{
    $i = 0;
    return ['@type' => 'BreadcrumbList', 'itemListElement' => array_map(function ($s) use (&$i, $url) { return ['@type' => 'ListItem', 'position' => ++$i, 'name' => $s[0], 'item' => "$url/" . $s[1]]; }, $steps)];
}
function graph_item(string $kind, array $x, string $url, string $page, string $pic): array
{
    $m = item_meta($kind, $x); $me = ['@id' => "$url/#person"];
    $c = ['name' => $x['title'], 'description' => $m['desc'], 'url' => $page, 'image' => $pic];
    return array_filter(match ($kind) {
        'product' => (float) $x['price'] <= 0 ? [] : ['@type' => 'Product', '@id' => "$page#product", 'category' => $x['category'], 'image' => ($all = array_map(fn($i) => "$url/uploads/$i", item_pics($x))) ? $all : $pic,
            'offers' => ['@type' => 'Offer', 'price' => number_format((float) $x['price'], 2, '.', ''), 'priceCurrency' => $x['currency'], 'url' => $page, 'seller' => $me, 'availability' => 'https://schema.org/' . (['Made to order' => 'MadeToOrder', 'Out of stock' => 'OutOfStock'][$x['stock']] ?? 'InStock')]] + $c,
        'service' => ['@type' => 'Service', '@id' => "$page#service", 'serviceType' => $x['title'], 'provider' => $me, 'areaServed' => graph_base($url)[0]['workLocation'] ?? null, 'offers' => (float) ($x['price'] ?? 0) > 0 ? ['@type' => 'Offer', 'price' => number_format((float) $x['price'], 2, '.', ''), 'priceCurrency' => $x['currency']] : null] + $c,
        'project' => ['@type' => 'CreativeWork', '@id' => "$page#work", 'creator' => $me, 'genre' => $x['category'], 'keywords' => $x['tools'], 'dateCreated' => preg_match('/^\d{4}$/', $x['year']) ? $x['year'] : null, 'sameAs' => safe_url($x['link']) ?: null] + $c,
        'post' => ['@type' => 'BlogPosting', '@id' => "$page#article", 'headline' => mb_substr($x['title'], 0, 110), 'datePublished' => $x['published_on'], 'dateModified' => max($m['changed'], $x['published_on']), 'author' => $me, 'publisher' => $me, 'mainEntityOfPage' => $page, 'inLanguage' => 'en', 'wordCount' => str_word_count(plain($x['body']))] + $c,
    });
}

// ---------- IndexNow: tells Bing, Yandex and others about new pages ----------

function indexnow_key(): string { return substr(hash_hmac('sha256', 'indexnow', (string) config('cron_key')), 0, 32); }
function site_is_public(): bool { return !preg_match('~//(localhost|127\.|192\.168\.|10\.|\[)~', base_url()); }
/** @return string '' when accepted, otherwise the problem */
function indexnow_send(): string
{
    if (!site_is_public()) return 'This works once the website is on your domain.';
    $url = base_url();
    $c = curl_init((string) (config('indexnow_url') ?? 'https://api.indexnow.org/indexnow'));
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 20, CURLOPT_POST => true, CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'],
        CURLOPT_POSTFIELDS => json_encode(['host' => parse_url($url, PHP_URL_HOST), 'key' => indexnow_key(), 'keyLocation' => "$url/" . indexnow_key() . '.txt', 'urlList' => array_map(fn($p) => "$url/{$p['path']}", site_pages())], JSON_UNESCAPED_SLASHES)]);
    $ok = curl_exec($c); $http = (int) curl_getinfo($c, CURLINFO_HTTP_CODE);
    if ($ok === false) return 'Bing could not be reached. Try again later.';
    return in_array($http, [200, 202], true) ? '' : ([403 => 'Bing could not confirm the site yet. Check that your website address is right, then try again.', 422 => 'The website address does not match this site. Check it in Search engines.', 429 => 'Sent too often. Try again tomorrow.'][$http] ?? "Bing answered with HTTP $http. Try again later.");
}
