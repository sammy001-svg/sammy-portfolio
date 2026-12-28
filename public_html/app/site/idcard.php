<header class="id">
<div class="face"><?php if (setting('photo')): ?><img src="uploads/<?= e(setting('photo')) ?>" alt="<?= e($name) ?>" width="200" height="200"><?php else: echo $mark; endif ?></div>
<div class="who"><<?= $idTag ?? 'h1' ?> class="nm"><?= e($name) ?></<?= $idTag ?? 'h1' ?>><p class="role" data-roles="<?= e(json_encode($roles)) ?>"><?= e($roles[0] ?? '') ?></p>
<?php if ($social): ?><div class="links"><?php foreach ($social as $s => $u): ?><a class="key" href="<?= e($u) ?>" target="_blank" rel="noopener me" aria-label="<?= $s === 'x' ? 'X' : ucfirst($s) ?>"><?= icon($s === 'x' ? 'x-social' : $s) ?></a><?php endforeach ?></div><?php endif ?>
<div class="links quad"><?php if ($main): ?><a class="btn fill" href="<?= e($main) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?><span>Chat on WhatsApp</span></a><?php endif ?>
<?php if (empty($noHub)): foreach (['market' => ['store', 'My Marketplace'], 'partner' => ['handshake', 'Partner with ' . explode(' ', trim($name))[0]], 'works' => ['briefcase', 'My Projects']] as $s => [$u, $l]): ?><button class="btn" data-open="<?= $s ?>" aria-haspopup="dialog"><?= icon($u) ?><span><?= e($l) ?></span></button><?php endforeach; endif ?></div></div>
<dl class="facts"><?php foreach ($phones as [$n, $l]): ?><div><dt>WhatsApp<?= $l ? ', ' . e($l) : '' ?></dt><dd><a href="<?= e(wa($n, $hello)) ?>" target="_blank" rel="noopener"><?= e($n) ?></a></dd></div><?php endforeach ?>
<?php if (setting('company')): ?><div><dt>Company</dt><dd><?= e(setting('company')) ?></dd></div><?php endif ?>
<?php if (setting('location')): ?><div><dt>Location</dt><dd><?= e(setting('location')) ?></dd></div><?php endif ?>
<?php if (setting('email')): ?><div><dt>Email</dt><dd><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></dd></div><?php endif ?></dl>
<?= lang_picker() ?><button class="key theme" data-theme-toggle aria-label="Switch between dark and light"><?= icon('sun') ?></button>
</header>
<?php if (empty($noHub)) require ROOT . '/app/site/hub.php' ?>
