<?php /** The "ask for a quotation" pop-up. $kind is service or product; $ask is the item, or null on a catalogue. Needs hub.php before it. */ $ask ??= null; $goods = $kind === 'product' ?>
<dialog id="quote" class="popup p-quote" aria-labelledby="quote-t"><?= $popHead('quote', 'Ask for a quotation', $goods ? 'Tell me how many you need and your budget.' : 'Tell me what you need and your budget.', 'receipt') ?>
<form class="pbody msg" action="request.php" method="post" data-ajax novalidate><input type="hidden" name="what" value="quote"><input type="hidden" name="kind" value="<?= $kind ?>"><input type="hidden" name="item" value="<?= e($ask['slug'] ?? '') ?>">
<p class="wide about-item" data-named<?= $ask ? '' : ' hidden' ?>><?= icon($goods ? 'shopping-bag' : 'layers') ?><span><b><?= e($ask['title'] ?? '') ?></b><small><?= $ask ? e(price_text($ask)) : '' ?></small></span></p>
<label class="wide" data-unnamed<?= $ask ? ' hidden' : '' ?>>What do you need?<input name="need" maxlength="190"></label>
<?php if ($goods): ?><label>Pieces needed<input name="quantity" type="number" inputmode="numeric" min="1" max="999999" step="1" value="1" required></label><?php endif ?>
<label<?= $goods ? '' : ' class="wide"' ?>>Your budget<span class="join"><?= $curPick('quote-cur') ?><input name="budget" type="number" inputmode="decimal" min="0" step="any"></span></label>
<label class="wide">When do you need it? <i>(optional)</i><input name="needed_by" type="date" min="<?= date('Y-m-d') ?>"></label>
<label class="wide">Details <i>(optional)</i><textarea name="message" rows="3" maxlength="4000" placeholder="<?= $goods ? 'Size, colour, where to deliver' : 'What it should do, examples you like' ?>"></textarea></label>
<label class="wide">Your name<input name="name" required maxlength="120" autocomplete="name"></label><label>Phone or WhatsApp<input name="phone" type="tel" maxlength="40" autocomplete="tel"></label><label>Email<input name="email" type="email" maxlength="190" autocomplete="email"></label><?= $trap ?>
<p class="note" role="status"></p><button class="btn fill"><?= icon('send') ?><span>Ask for a quotation</span></button></form></dialog>
