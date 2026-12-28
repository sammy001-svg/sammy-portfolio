<?php if (setting('banner')): ?><div class="banner photo"><img src="uploads/<?= e(setting('banner')) ?>" alt=""></div>
<?php else: ?><div class="banner" aria-hidden="true"><div class="wrap desk">
<div class="win editor"><p class="tb"><i></i><i></i><i></i><span>portfolio.html</span></p><pre><?php
$code = ['<section class="portfolio">', '  <h1>' . $name . '</h1>', '  <p>Web, software and design</p>', '  <a href="#work">See my work</a>', '</section>', '', '<style>', '  .portfolio { color: ' . $accent . '; }'];
foreach ($code as $i => $l) echo '<b>' . ($i + 1) . '</b>' . preg_replace(['/(&lt;\/?)(\w+)/', '/(&quot;.*?&quot;)/', '/(#[0-9a-f]{6})/'], ['<u>$1$2</u>', '<s>$1</s>', '<s>$1</s>'], e($l)) . "\n"; ?></pre></div>
<div class="win studio"><p class="tb"><i></i><i></i><i></i><span>brand-mark.ai</span></p><div class="stage"><div class="toolbox"><?php foreach (['pen-tool', 'layers', 'palette', 'search'] as $t) echo icon($t); ?></div>
<svg viewBox="0 0 300 180"><rect x="30" y="8" width="240" height="164" class="sheet"/><path class="guide" d="M30 90H270M150 8V172M68 8V172M232 8V172"/><circle class="guide" cx="150" cy="90" r="62"/><path class="mark" d="M150 34 198 62V118L150 146 102 118V62Z"/><path class="mark in" d="M172 74 150 61 128 74V87L172 100V113L150 126 128 113"/><g class="node"><rect x="146" y="30" width="8" height="8"/><rect x="194" y="58" width="8" height="8"/><rect x="194" y="114" width="8" height="8"/><rect x="146" y="142" width="8" height="8"/><rect x="98" y="114" width="8" height="8"/><rect x="98" y="58" width="8" height="8"/></g></svg>
<div class="swatches"><i></i><i></i><i></i><i></i></div></div></div>
</div></div><?php endif ?>
