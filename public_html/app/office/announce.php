<?php
/** One announcement: preview, who gets it, send, and progress. */
$id = (int) $rec['id']; $who = news_people($rec['send_by']); $left = news_left($rec); $noSms = $rec['send_by'] !== 'email' && !sms_ready();
if ($noSms) $left = array_filter($left, fn($x) => $x[0] !== 'sms');
$st = array_column(rows('SELECT status, COUNT(*) n FROM {outbox} WHERE origin LIKE ? GROUP BY status', ["news:$id:%"]), 'n', 'status');
$gone = (int) ($st['sent'] ?? 0) + (int) ($st['delivered'] ?? 0); $wait = (int) ($st['queued'] ?? 0) + (int) ($st['sending'] ?? 0); $lost = (int) ($st['failed'] ?? 0); $all = $gone + $wait + $lost;
$n = count($left); $word = fn(int $c) => $c === 1 ? '1 message' : "$c messages";
?>
<div class="head"><?= head_tile() ?><div class="ht"><p class="crumb"><a href="?p=news"><?= icon('chevron-left') ?>Announcements</a></p><h1><?= e($rec['title']) ?></h1></div>
<div class="actions"><a class="btn" href="?p=news&amp;a=edit&amp;id=<?= $id ?>"><?= icon('pencil') ?>Edit</a><?= post_button("?p=news&a=test&id=$id", 'Send me a test', 'send') ?><?= $n ? post_button("?p=news&a=send&id=$id", $all ? "Send to $n more" : 'Send it', 'megaphone', 'btn primary', 'Send ' . $word($n) . ($all ? ' to people who have not had it' : '') . ' now?') : '' ?><?= post_button("?p=news&a=delete&id=$id", 'Delete', 'trash-2', 'btn icon-only', 'Delete this announcement? This cannot be undone.') ?></div></div>
<?php if ($noSms): ?><p class="flash bad"><?= icon('circle-alert') ?><span>SMS is not set up yet, so only emails can go out. <a href="?p=account&amp;a=edit&amp;s=sms">Add your Shanfix SMS details</a></span></p><?php endif ?>
<section class="figures"><?php foreach ($who as $ch => $list): if ($rec['send_by'] !== 'both' && $rec['send_by'] !== $ch) continue; ?><div><span>People who get <?= $ch === 'sms' ? 'SMS' : 'email' ?></span><b><?= count($list) ?></b></div><?php endforeach ?><?php if ($all): ?><div><span>Sent</span><b><?= $gone ?> of <?= $all ?></b></div><div><span>Waiting</span><b><?= $wait ?></b></div><?php if ($lost): ?><div><span>Not sent</span><b><?= $lost ?></b><a href="?p=outbox&amp;f=failed">See why</a></div><?php endif; endif ?></section>
<?php if ($all): ?><?= meter($gone / $all * 100) ?><?php endif ?>
<?php if ($wait): ?><p class="going"><?= icon('clock') ?><span>Going out in groups of 40, between 8:00 and 20:00.</span><?= post_button("?p=news&a=halt&id=$id", 'Stop sending', 'x', 'btn', 'Stop the ' . $word($wait) . ' still waiting?') ?></p>
<?php elseif (!$n && !$all): ?><p class="going"><?= icon('users') ?><span>Nobody can receive this yet. People sign up on your website, or you can <a href="?p=subscribers&amp;a=new">add a subscriber</a>.</span></p><?php endif ?>
<?php [$s] = news_mail($rec, 'Ann', ''); $stop = base_url() . '/' . page_link('updates', '1s0a1b2c3d4e5f60'); ?>
<?= preview_pair($rec['send_by'] !== 'sms' ? "?p=news&a=mail&id=$id" : '', $s, $rec['send_by'] !== 'email' ? fill_in(news_sms($rec, $stop), ['name' => 'Ann'], false) : '') ?>
