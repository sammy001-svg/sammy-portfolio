<?php
/** Share window. Needs $share = [address, title, text], and $file (a contact file address) on a card page. */
[$su, $st, $sx] = $share; $q = rawurlencode($su); $msg = rawurlencode(trim("$sx\n$su"));
?>
<dialog id="share" class="share" aria-labelledby="share-t"><form method="dialog"><button class="key close" aria-label="Close"><?= icon('x') ?></button></form>
<h2 id="share-t"><?= e($st) ?></h2>
<?= qr_svg($su, 'QR code that opens this page') ?>
<p class="hint">Scan with a phone camera to open it</p>
<div class="copy"><input value="<?= e($su) ?>" readonly aria-label="Address of this page"><button class="btn fill" type="button" data-copy="<?= e($su) ?>"><?= icon('copy') ?><span>Copy</span></button></div>
<div class="ways">
<a href="https://wa.me/?text=<?= $msg ?>" target="_blank" rel="noopener"><span class="key"><?= icon('whatsapp') ?></span>WhatsApp</a>
<a href="mailto:?subject=<?= rawurlencode($st) ?>&amp;body=<?= $msg ?>"><span class="key"><?= icon('mail') ?></span>Email</a>
<a href="https://www.facebook.com/sharer/sharer.php?u=<?= $q ?>" target="_blank" rel="noopener"><span class="key"><?= icon('facebook') ?></span>Facebook</a>
<a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= $q ?>" target="_blank" rel="noopener"><span class="key"><?= icon('linkedin') ?></span>LinkedIn</a>
<button type="button" data-native="<?= e(json_encode(['title' => $st, 'text' => $sx, 'url' => $su])) ?>" hidden><span class="key"><?= icon('share-2') ?></span>More</button>
</div>
<?php if (!empty($file)): ?><p class="vc"><button type="button" class="btn" data-copy="<?= e($file) ?>"><?= icon('id-card') ?><span>Copy the vCard link</span></button></p><?php endif ?>
</dialog>
