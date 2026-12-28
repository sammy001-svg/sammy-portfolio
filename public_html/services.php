<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
boot();
$kind = 'service';
require ROOT . '/app/site/catalog.php';
