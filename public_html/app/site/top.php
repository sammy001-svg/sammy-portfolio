<?php /** The bar across the marketplace and project pages. Needs common.php; $spot is the open page. */ $spot ??= '' ?>
<header class="top"><div class="wrap">
<a class="brand" href="./"><span class="bf"><?php if (setting('photo')): ?><img src="uploads/<?= e(setting('photo')) ?>" alt="" width="46" height="46"><?php else: echo $mark; endif ?></span><span><b><?= e($name) ?></b><small><?= e($roles[0] ?? '') ?></small></span></a>
<nav aria-label="Main"><a href="./">Home</a><?php foreach (['services' => 'Services', 'products' => 'Products'] as $topK => $topL): ?><a href="<?= page_link($topK) ?>"<?= $spot === $topK ? ' aria-current="page"' : '' ?>><?= $topL ?></a><?php endforeach ?><button data-open="works" aria-haspopup="dialog"<?= $spot === 'projects' ? ' aria-current="page"' : '' ?>>Projects</button><button data-open="partner" aria-haspopup="dialog">Partner</button></nav>
<?= lang_picker() ?><button class="key" data-theme-toggle aria-label="Switch between dark and light"><?= icon('sun') ?></button>
</div></header>
