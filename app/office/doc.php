<?php
$id = (int) $rec['id']; $files = doc_files($id); $on = doc_open($rec); $pw = unseal((string) $rec['password']);
$path = page_link('share', $rec['token']);
$say = setting('name') . ' shared “' . $rec['title'] . '” with you.' . ($pw !== '' ? ' It opens with a password.' : '');
$text = "$say\n" . base_url() . "/$path";
$mail = fn(string $by) => '?' . http_build_query(['p' => 'outbox', 'a' => 'new', 'by' => $by, 'to_name' => '', 'subject' => $rec['title'], 'message' => $by === 'sms' ? strtr($text, ['“' => '"', '”' => '"']) : "Hello {name},\n\n$text"]);
$row = fn(string $l, string $v, string $x = '') => "<div><dt>$l</dt><dd>$v</dd>$x</div>";
?>
<div class="head"><?= head_tile() ?><div class="ht"><p class="crumb"><a href="?p=docs"><?= icon('chevron-left') ?>Shared documents</a></p><h1><?= e($rec['title']) ?></h1></div>
<div class="actions"><a class="btn" href="?p=docs&amp;a=edit&amp;id=<?= $id ?>"><?= icon('pencil') ?>Edit</a><?= post_button("?p=docs&a=delete&id=$id", 'Delete', 'trash-2', 'btn', 'Delete this share and its files? The link will stop working.') ?></div></div>
<?php if (!$on): ?><p class="flash warn"><?= icon('circle-alert') ?><?= $rec['live'] ? 'This link ended on ' . d($rec['expires_on']) . '. Edit the last day to open it again.' : 'This link is off. People who open it see a polite notice.' ?></p>
<?php else: require __DIR__ . '/share_bar.php'; endif ?>
<section class="figures"><div><span>Opened</span><b><?= number_format((int) $rec['views']) ?></b></div><div><span>Files downloaded</span><b><?= number_format(array_sum(array_column($files, 'downloads'))) ?></b></div><div><span>Last opened</span><b><?= $rec['opened_at'] ? d($rec['opened_at'], 'j M, H:i') : 'Not yet' ?></b></div></section>
<div class="dash">
<section class="card w8"><header><h2><?= $files ? 'Files' : 'Message' ?></h2><a class="btn" href="?p=docs&amp;a=edit&amp;id=<?= $id ?>"><?= icon($files ? 'plus' : 'pencil') . ($files ? 'Add or remove' : 'Edit') ?></a></header>
<?php if ($files): ?><ul class="up-list"><?php foreach ($files as $f): [$look, $ic] = file_look($f['name']); ?><li><span class="ft <?= $look ?>"><?= icon($ic) ?></span><span class="un"><b><?= e($f['name']) ?></b><small><?= file_size_text((float) $f['size']) ?>, downloaded <?= number_format((int) $f['downloads']) ?> <?= (int) $f['downloads'] === 1 ? 'time' : 'times' ?></small></span><a class="btn icon-only" href="?p=docs&amp;a=file&amp;f=<?= $f['id'] ?>" aria-label="Download <?= e($f['name']) ?>" title="Download"><?= icon('download') ?></a></li><?php endforeach ?></ul><?php endif ?>
<?php if ($rec['message'] !== ''): ?><?= $files ? '<h3 class="under-h">Message</h3>' : '' ?><div class="doc-msg"><?= rich($rec['message']) ?></div><?php endif ?></section>
<div class="w4 stack-in"><section class="card setbox"><h2>Who can open it</h2><dl>
<div><dt>Link</dt><dd class="sp"><?= $rec['live'] ? 'On' : 'Off' ?><form method="post" class="inline" action="?p=docs&amp;a=live&amp;id=<?= $id ?>"><?= csrf_field() ?><input type="hidden" name="back" value="view"><button class="switch" role="switch" aria-checked="<?= $rec['live'] ? 'true' : 'false' ?>" aria-label="Link is on"></button></form></dd></div>
<?= $row('Prepared for', $rec['recipient'] !== '' ? e($rec['recipient']) : 'Anyone with the link') . $row('Last day', $rec['expires_on'] ? d($rec['expires_on']) : 'No end date') . $row('Downloads', $rec['download'] ? 'Allowed' : 'View only') ?>
<div><dt>Password</dt><dd class="sp"><?php if ($pw !== ''): ?><code><?= e($pw) ?></code><button type="button" class="btn" data-copy="<?= e($pw) ?>"><?= icon('copy') ?><span>Copy</span></button><?php else: ?>None<?php endif ?></dd></div></dl></section>
<?php if ($on): ?><section class="card"><h2>Send the link</h2><div class="sendit"><a class="btn" href="<?= e($mail('sms')) ?>"><?= icon('smartphone') ?>SMS</a><a class="btn" href="<?= e($mail('email')) ?>"><?= icon('mail') ?>Email</a></div><?php if ($pw !== ''): ?><p class="muted">Send the password separately, so the link alone is not enough.</p><?php endif ?></section><?php endif ?>
<section class="card"><h2>Sent it to the wrong person?</h2><p class="muted">Make a new link. The old one stops working at once.</p><?= post_button("?p=docs&a=renew&id=$id", 'Make a new link', 'refresh-cw', 'btn', 'Make a new link? Everyone who has the old one will need the new one.') ?></section></div>
</div>
