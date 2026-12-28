<?php $r = $rec; $ph = array_filter([setting('phone1'), setting('phone2')]); ?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= e($r['subject'] . ' - ' . $r['to_name']) ?></title><link rel="stylesheet" href="../assets/css/letter.css"><script src="../assets/js/print.js" defer></script></head><body>
<p class="tools"><button id="print">Print or save as PDF</button> <a href="?p=letters&amp;a=edit&amp;id=<?= $r['id'] ?>">Edit letter</a></p>
<article class="sheet" style="--accent:<?= e(setting('accent', '#ff014f')) ?>">
<header><div><strong><?= e(setting('name')) ?></strong><span><?= e(implode(' · ', array_slice(lines(setting('roles')), 0, 2))) ?></span><span><?= e(setting('company')) ?></span></div><address><?php foreach ($ph as $x) echo e($x) . '<br>'; foreach (['email', 'location'] as $k) if (setting($k)) echo e(setting($k)) . '<br>'; ?></address></header>
<p><?= d($r['letter_date'], 'j F Y') ?><?= $r['ref_no'] ? '<br>Ref: ' . e($r['ref_no']) : '' ?></p>
<p><?= implode('<br>', array_map('e', array_merge(array_filter([$r['to_name'], $r['to_title'], $r['to_org']]), lines($r['to_address'])))) ?></p>
<p><?= e($r['salutation']) ?></p><h1><?= e($r['subject']) ?></h1><?= rich($r['body']) ?>
<footer><p><?= e($r['closing']) ?></p><?php if (setting('signature')): ?><img src="file.php?f=<?= e(setting('signature')) ?>" alt="Signature"><?php else: ?><div class="gap"></div><?php endif ?><p><strong><?= e(setting('name')) ?></strong><br><?= e(setting('company')) ?></p></footer></article></body></html>
