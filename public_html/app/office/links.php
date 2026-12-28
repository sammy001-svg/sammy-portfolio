<?php
$list = rows("SELECT * FROM {links} ORDER BY {$m['order']}");
$path = page_link('links');
$clicks = array_sum(array_column($list, 'clicks'));
?>
<div class="head"><?= head_tile() ?><div class="ht"><h1>Links page</h1><p class="muted">Drag to arrange. The top link is seen first.</p></div><div class="actions"><a class="btn" href="?p=links&amp;a=new&amp;kind=heading"><?= icon('heading') ?>Add a heading</a><a class="btn primary" href="?p=links&amp;a=new"><?= icon('plus') ?>Add link</a></div></div>
<?php require __DIR__ . '/share_bar.php' ?>
<?php if (!$list): ?><div class="empty"><span class="tile big"><?= icon('link') ?></span><p>No links yet. Add your first one.</p><a class="btn primary" href="?p=links&amp;a=new"><?= icon('plus') ?>Add link</a></div>
<?php else: ?><ol class="sorter" data-order="?p=links&amp;a=order" data-t="<?= csrf() ?>"><?php foreach ($list as $r): $hd = $r['kind'] === 'heading'; $to = $r['kind'] === 'page' ? (LINK_PAGES[$r['page']][0] ?? '') : preg_replace('~^(https?://(www\.)?|mailto:|tel:)|/$~i', '', $r['url']); ?>
<li data-id="<?= $r['id'] ?>" class="<?= ($hd ? 'hd ' : '') . ($r['live'] ? '' : 'off') ?>"><button type="button" class="grip" aria-label="Move <?= e($r['title']) ?>. Use the up and down arrow keys."><?= icon('grip-vertical') ?></button>
<span class="tile"><?= $r['image'] ? '<img src="../uploads/' . e($r['image']) . '" alt="">' : icon(link_icon($r)) ?></span>
<a class="st" href="?p=links&amp;a=edit&amp;id=<?= $r['id'] ?>"><b><?= e($r['title']) ?></b><small><?= $hd ? 'Heading' : e($to) ?></small></a>
<?php if (!$hd): ?><span class="ck"><b><?= number_format((int) $r['clicks']) ?></b> <?= (int) $r['clicks'] === 1 ? 'click' : 'clicks' ?></span><?php endif ?>
<form method="post" class="inline" action="?p=links&amp;a=live&amp;id=<?= $r['id'] ?>"><?= csrf_field() ?><button class="switch" role="switch" aria-checked="<?= $r['live'] ? 'true' : 'false' ?>" aria-label="Show <?= e($r['title']) ?>"></button></form>
<?= post_button("?p=links&a=delete&id={$r['id']}", 'Delete', 'trash-2', 'btn icon-only', 'Delete “' . $r['title'] . '”? This cannot be undone.') ?></li>
<?php endforeach ?></ol><p class="muted"><?= number_format($clicks) ?> <?= $clicks === 1 ? 'click' : 'clicks' ?> in total.</p><?php endif ?>
