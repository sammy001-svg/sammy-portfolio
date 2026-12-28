<?php
$list = rows("SELECT * FROM {cards} ORDER BY {$m['order']}");
$path = page_link('cards');
?>
<div class="head"><?= head_tile() ?><div class="ht"><h1>Digital cards</h1><p class="muted">People can download each card, or save it to their phone contacts.</p></div><div class="actions"><a class="btn primary" href="?p=cards&amp;a=new"><?= icon('plus') ?>Add a card</a></div></div>
<?php require __DIR__ . '/share_bar.php' ?>
<?php if (!$list): ?><div class="empty"><span class="tile big"><?= icon('id-card') ?></span><p>No cards yet. Type your details and watch the card appear.</p><a class="btn primary" href="?p=cards&amp;a=new"><?= icon('plus') ?>Add a card</a></div><?php endif ?>
<ol class="cardlist sorter" data-order="?p=cards&amp;a=order" data-t="<?= csrf() ?>"><?php foreach ($list as $r): $l = page_link('cards', $r['slug']); $u = base_url() . "/$l"; ?>
<li data-id="<?= $r['id'] ?>" data-card="<?= e(slugify($r['name'] . ' ' . $r['company'])) ?>-card" class="card<?= $r['live'] ? '' : ' off' ?>"<?= $r['shot'] === '' ? ' data-shot="?p=cards&amp;a=shot&amp;id=' . $r['id'] . '"' : '' ?>>
<div class="cl-h"><button type="button" class="grip" aria-label="Move the card of <?= e($r['name']) ?>. Use the up and down arrow keys."><?= icon('grip-vertical') ?></button><a class="st" href="?p=cards&amp;a=edit&amp;id=<?= $r['id'] ?>"><b><?= e($r['name']) ?></b><small><?= e(implode(', ', array_filter([$r['job'], $r['company']]))) ?></small></a><span class="ck"><b><?= number_format((int) $r['saves']) ?></b> <?= (int) $r['saves'] === 1 ? 'contact save' : 'contact saves' ?></span>
<form method="post" class="inline" action="?p=cards&amp;a=live&amp;id=<?= $r['id'] ?>"><?= csrf_field() ?><button class="switch" role="switch" aria-checked="<?= $r['live'] ? 'true' : 'false' ?>" aria-label="Show this card on the website"></button></form></div>
<div class="faces"><?= card_svg($r, 'front', $u) . card_svg($r, 'back', $u) ?></div>
<div class="cl-f"><a class="btn primary" href="?p=cards&amp;a=edit&amp;id=<?= $r['id'] ?>"><?= icon('pencil') ?>Edit</a><button type="button" class="btn" data-copy="<?= e($u) ?>"><?= icon('copy') ?><span>Copy link</span></button><?php if ($r['live']): ?><a class="btn" href="../<?= e($l) ?>" target="_blank"><?= icon('external-link') ?>Open</a><?php endif ?><button type="button" class="btn" data-dl="pdf"><?= icon('download') ?>PDF</button><?= post_button("?p=cards&a=delete&id={$r['id']}", 'Delete', 'trash-2', 'btn icon-only', 'Delete this card? Its link and QR code will stop working.') ?></div>
<p class="muted" role="status"></p></li>
<?php endforeach ?></ol>
