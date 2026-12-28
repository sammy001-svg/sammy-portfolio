<?php
/** /sitemap.xml, /robots.txt and the small key file that proves the site to Bing. */
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
boot();
$show = $_GET['show'] ?? '';
if ($show === 'robots') {
    header('Content-Type: text/plain; charset=utf-8');
    exit("User-agent: *\nDisallow:\n\nSitemap: " . base_url() . '/' . page_link('sitemap.xml') . "\n");
}
if ($show === 'key') {
    header('Content-Type: text/plain; charset=utf-8');
    if (!is_string($_GET['k'] ?? null) || !hash_equals(indexnow_key(), $_GET['k'])) { http_response_code(404); exit('Not found.'); }
    exit(indexnow_key());
}
$x = fn(string $s) => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
foreach (site_pages() as $p) {
    $pics = array_filter($p['kind'] === 'home' ? [setting('photo'), setting('about_image')] : [$p['image']]);
    echo '  <url><loc>' . $x(base_url() . '/' . $p['path']) . '</loc>' . ($p['changed'] ? "<lastmod>{$p['changed']}</lastmod>" : '');
    foreach ($pics as $i) echo '<image:image><image:loc>' . $x(base_url() . "/uploads/$i") . '</image:loc></image:image>';
    echo "</url>\n";
}
echo "</urlset>\n";
