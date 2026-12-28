<?php
$album = is_string($_GET['album'] ?? null) ? $_GET['album'] : '';
$albums = array_column(rows("SELECT DISTINCT album FROM {gallery} WHERE album<>'' ORDER BY album"), 'album');
$pg = max(1, (int) ($_GET['pg'] ?? 1));
$ph = rows('SELECT * FROM {gallery}' . ($album !== '' ? ' WHERE album=?' : '') . " ORDER BY {$m['order']} LIMIT 61 OFFSET " . ($pg - 1) * 60, $album !== '' ? [$album] : []);
$more = count($ph) > 60; $ph = array_slice($ph, 0, 60);
?>
<div class="head"><?= head_tile() ?><div class="ht"><h1>Family gallery</h1><p class="muted">Private. These photos never appear on the website.</p></div><div class="actions"><a class="btn primary" href="?p=gallery&amp;a=new"><?= icon('plus') ?>Add photos</a></div></div>
<?php if (!$ph): ?><div class="empty"><span class="tile big"><?= icon('images') ?></span><p>No photos yet.</p></div><?php endif ?>
<?php if ($albums): ?><p class="chips"><a href="?p=gallery"<?= $album === '' ? ' aria-current="true"' : '' ?>>All</a><?php foreach ($albums as $x): ?><a href="?p=gallery&amp;album=<?= e(rawurlencode($x)) ?>"<?= $x === $album ? ' aria-current="true"' : '' ?>><?= e($x) ?></a><?php endforeach ?></p><?php endif ?>
<div class="photos"><?php foreach ($ph as $r): $u = e(img_src($r['photo'], true)); ?><figure><a href="<?= $u ?>" target="_blank"><img loading="lazy" src="<?= $u ?>" alt="<?= e($r['caption'] ?: 'Family photo') ?>"></a><figcaption><span><?= e($r['caption']) ?><small><?= e(trim($r['album'] . ' ' . d($r['taken_on']))) ?></small></span><a class="btn icon-only" href="?p=gallery&amp;a=edit&amp;id=<?= $r['id'] ?>" aria-label="Edit"><?= icon('pencil') ?></a><?= post_button("?p=gallery&a=delete&id={$r['id']}", 'Delete', 'trash-2', 'btn icon-only', 'Delete this photo? This cannot be undone.') ?></figcaption></figure><?php endforeach ?></div>
<?php if ($pg > 1 || $more): ?><p class="pager"><?php if ($pg > 1): ?><a class="btn" href="?p=gallery&amp;album=<?= e(rawurlencode($album)) ?>&amp;pg=<?= $pg - 1 ?>">Newer</a><?php endif; if ($more): ?><a class="btn" href="?p=gallery&amp;album=<?= e(rawurlencode($album)) ?>&amp;pg=<?= $pg + 1 ?>">Older</a><?php endif ?></p><?php endif ?>
