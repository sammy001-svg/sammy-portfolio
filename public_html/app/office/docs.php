<?php
$list = rows('SELECT d.*, COUNT(f.id) AS files, COALESCE(SUM(f.size),0) AS size, COALESCE(SUM(f.downloads),0) AS downloads FROM {docs} d LEFT JOIN {doc_files} f ON f.doc_id=d.id GROUP BY d.id ORDER BY d.id DESC');
$sum = fn(string $k) => array_sum(array_column($list, $k));
?>
<div class="head"><?= head_tile() ?><div class="ht"><h1>Shared documents</h1><p class="muted">Each share has its own private link. It is not shown on your website.</p></div><div class="actions"><a class="btn primary" href="?p=docs&amp;a=new"><?= icon('plus') ?>Share documents</a></div></div>
<?php if (!$list): ?><div class="empty"><span class="tile big"><?= icon('folder-open') ?></span><p>Nothing shared yet. Add files, get a link, and send it to anyone.</p><a class="btn primary" href="?p=docs&amp;a=new"><?= icon('plus') ?>Share documents</a></div>
<?php else: ?><section class="figures"><div><span>Working links</span><b><?= count(array_filter($list, 'doc_open')) ?></b></div><div><span>Times opened</span><b><?= number_format($sum('views')) ?></b></div><div><span>Files downloaded</span><b><?= number_format($sum('downloads')) ?></b></div><div><span>Space used</span><b><?= file_size_text($sum('size')) ?></b></div></section>
<ul class="sorter shares"><?php foreach ($list as $r): $on = doc_open($r); $n = (int) $r['files']; ?>
<li class="<?= $on ? '' : 'off' ?>"><span class="tile big"><?= icon($r['password'] !== '' ? 'lock' : ($n ? 'folder-open' : 'file-text')) ?></span>
<a class="st" href="?p=docs&amp;a=view&amp;id=<?= $r['id'] ?>"><b><?= e($r['title']) ?></b><small><?= ($n ? $n . ($n === 1 ? ' file, ' : ' files, ') . file_size_text((float) $r['size']) : 'Message only') . ($r['recipient'] !== '' ? ', for ' . e($r['recipient']) : '') ?></small></a>
<?= !$r['live'] ? badge('Off') : (!$on ? badge('Ended ' . d($r['expires_on'], 'j M'), 'bad') : ($r['expires_on'] ? badge('Until ' . d($r['expires_on'], 'j M'), 'warn') : badge('On', 'good'))) ?>
<span class="ck"><b><?= number_format((int) $r['views']) ?></b> opened</span>
<?php if ($on): ?><button type="button" class="btn" data-copy="<?= e(base_url() . '/' . page_link('share', $r['token'])) ?>"><?= icon('copy') ?><span>Copy link</span></button><?php endif ?>
<?= post_button("?p=docs&a=delete&id={$r['id']}", 'Delete', 'trash-2', 'btn icon-only', 'Delete “' . $r['title'] . '” and its files? The link will stop working.') ?></li>
<?php endforeach ?></ul><?php endif ?>
