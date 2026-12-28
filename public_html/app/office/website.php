<?php
$c = fn(string $t, string $w = '1=1') => (int) val("SELECT COUNT(*) FROM {{$t}} WHERE $w");
$todo = [
    ['Profile photo', setting('photo') !== '', '?p=site&a=edit&g=0'], ['Portrait in the About section', setting('about_image') !== '', '?p=site&a=edit&g=2'], ['CV to download', setting('cv') !== '', '?p=site&a=edit&g=2'],
    ['At least 4 projects', $c('projects', 'live=1') >= 4, '?p=projects'], ['A client testimonial', $c('testimonials', 'live=1') > 0, '?p=testimonials'],
    ['Social links', (bool) array_filter(['facebook', 'instagram', 'linkedin', 'github', 'behance', 'x'], fn($k) => setting($k) !== ''), '?p=site&a=edit&g=3'], ['Email address for reminders and messages', setting('notify_email') !== '', '?p=account&a=edit&s=prefs'],
];
$todo = array_values(array_filter($todo, fn($t) => $GLOBALS['me']['owner'] || !str_contains($t[2], 'p=account')));
$ok = count(array_filter($todo, fn($t) => $t[1]));
$li = '';
foreach ($todo as [$l, $d, $u]) $li .= '<li class="' . ($d ? 'ok' : '') . '">' . icon($d ? 'circle-check' : 'plus') . ($d ? '<span>' . e($l) . '</span>' : '<a href="' . e($u) . '">' . e($l) . '</a>') . '</li>';
$ms = '';
foreach (rows('SELECT * FROM {messages} ORDER BY id DESC LIMIT 5') as $r) $ms .= '<li>' . avatar($r['name']) . '<a href="?p=messages">' . e($r['name']) . '<small>' . e(mb_strimwidth($r['body'], 0, 60, '…')) . '</small></a>' . ($r['is_read'] ? '' : badge('New', 'bad')) . '</li>';
$tiles = '';
foreach (['docs', 'links', 'cards', 'products', 'projects', 'services', 'skills', 'experience', 'testimonials', 'clients', 'posts'] as $k) { if (!sees(area($k))) continue; $m = module($k); $tiles .= '<a href="?p=' . $k . '"><span class="tile">' . icon($m['icon']) . '</span><b>' . $c($k) . '</b><span>' . e($m['title']) . '</span></a>'; }
echo welcome('Website', $ok === count($todo) ? 'Everything visitors look for is in place.' : 'Your site is ' . round($ok / count($todo) * 100) . '% complete. Finish the list below to make it stronger.', act('?p=site', 'globe', 'Edit content', 'site') . act('?p=projects&a=new', 'briefcase', 'Add a project', 'life') . act('?p=posts&a=new', 'pencil', 'Write a post', 'plan'));
?>
<nav class="counts" aria-label="Website sections"><?= $tiles ?></nav>
<div class="dash">
<?= card('Live preview', '<div class="preview-frame"><iframe src="../" title="Your website" loading="lazy" tabindex="-1"></iframe></div>', 'w8', '../', 'Open website') ?>
<?= card('Finish your website', '<div class="progress">' . meter($ok / count($todo) * 100) . "<small>$ok of " . count($todo) . '</small></div><ul class="checks2">' . $li . '</ul>', 'w4') ?>
<?= card('Latest messages', $ms ? "<ul class=\"people\">$ms</ul>" : none('Messages from your contact form arrive here.'), 'w12', '?p=messages') ?>
</div>
