<?php $all ??= own_texts(); $on = langs_on() ?>
<div class="head"><?= head_tile() ?><div class="ht"><h1>Languages</h1><p class="muted">Menus and forms are already translated. Here you translate what you wrote yourself. Whatever is missing shows in English.</p></div></div>
<div class="dash">
<?php foreach (LANG_NAME as $l => $name): $live = in_array($l, $on, true); $sum = array_sum(array_map(fn($x) => count($x[1]), $all)); $ok = array_sum(array_map(fn($x) => lang_done($x[1], $l), $all)); ?>
<section class="card w6"><header class="lh"><h2><?= $name ?></h2><?= badge($live ? 'On' : 'Off', $live ? 'good' : 'warn') . post_button("?p=languages&a=switch&l=$l", $live ? 'Turn off' : 'Turn on', '', 'btn') ?></header>
<div class="progress"><?= meter($sum ? $ok / $sum * 100 : 100) ?><small><?= "$ok of $sum texts" ?></small></div>
<ul class="trs"><?php foreach ($all as $g => [$label, $texts]): $d = lang_done($texts, $l); $left = count($texts) - $d; ?><li><a href="?p=languages&amp;a=edit&amp;l=<?= $l ?>&amp;g=<?= rawurlencode($g) ?>"><?= e($label) ?></a><?= $left ? badge("$left to translate", 'warn') : badge('Done', 'good') ?></li><?php endforeach ?></ul></section>
<?php endforeach ?>
</div>
<p class="muted">Dates, forms and replies on the page change too. Emails, SMS and shared documents stay in English.</p>
