<?php
/** The pop-ups behind "My Marketplace", "Partner" and "My Projects". Needs common.php. */
require_once ROOT . '/app/site/art.php';
$hubMe = explode(' ', trim($name))[0]; $hubCount = ['service' => count(live_rows('services')), 'product' => count(live_rows('products'))];
$hubWork = array_values(array_filter(live_rows('projects'), fn($p) => item_ready('project', $p)));
$hubChat = fn(string $t) => $phones ? wa(reset($phones)[0], "Hello $name, $t") : './#contact';
$popHead = fn(string $id, string $title, string $text, string $ic, string $back = '') => '<header>' . ($back ? '<button type="button" class="pb" data-open="' . $back . '" aria-label="Back">' . icon('chevron-left') . '</button>' : '')
    . '<span class="pi">' . icon($ic) . '</span><div><h2 id="' . $id . '-t">' . e($title) . '</h2><p>' . e($text) . '</p></div><form method="dialog"><button class="pb" aria-label="Close">' . icon('x') . '</button></form></header>';
$curs = array_column(rows('SELECT code FROM {currencies} ORDER BY code'), 'code'); $trap = '<label class="trap" aria-hidden="true">Leave this empty<input name="website" tabindex="-1" autocomplete="off"></label>';
$curPick = fn(string $id) => '<select name="currency" id="' . $id . '" aria-label="Currency">' . implode('', array_map(fn($c) => '<option' . ($c === base_cur() ? ' selected' : '') . '>' . e($c) . '</option>', $curs ?: ['KES'])) . '</select>';
$soda = max(1, (int) setting('soda_price', '100')); $sodaMp = mpesa_ready(); $sodaBank = bank_ready();
?>
<dialog id="market" class="popup p-market" aria-labelledby="market-t"><?= $popHead('market', 'My Marketplace', 'What are you looking for?', 'store') ?>
<div class="pbody halls"><?php foreach (['service' => ['services', 'Services', 'Websites, software, branding and design', 'code'], 'product' => ['products', 'Products', $hubCount['product'] ? 'See prices, or name your budget and ask for a quotation' : 'Tell me what you need and your budget', 'megaphone']] as $hubK => [$hubP, $hubT, $hubD, $hubA]): ?>
<a class="hall" href="<?= page_link($hubP) ?>"><span class="shot"><?= art($hubA) ?></span><span class="ht"><b><?= $hubT ?></b><small><?= $hubD ?></small><span class="go2"><?= $hubCount[$hubK] ? 'Browse ' . $hubCount[$hubK] : 'Open' ?><?= icon('arrow-right') ?></span></span></a><?php endforeach ?></div></dialog>

<dialog id="partner" class="popup p-partner" aria-labelledby="partner-t"><?= $popHead('partner', "Partner with $hubMe", 'Three ways to work together or show support.', 'handshake') ?>
<div class="pbody ways3"><?php foreach ([['soda', 'cup-soda', "Buy $hubMe a soda", 'Say thank you with any amount'], ['proposal', 'file-pen-line', 'Project proposal', 'Tell me about something we could build'], ['works', 'briefcase', 'My projects', 'See what I have worked on']] as [$hubI, $hubIc, $hubT, $hubD]): ?>
<button type="button" class="w-<?= $hubI ?>" data-open="<?= $hubI ?>"><span class="ci"><?= icon($hubIc) ?></span><span><b><?= e($hubT) ?></b><small><?= $hubD ?></small></span><?= icon('arrow-right') ?></button><?php endforeach ?></div></dialog>

<dialog id="soda" class="popup p-soda" aria-labelledby="soda-t"><?= $popHead('soda', "Buy $hubMe a soda", 'Any amount is appreciated.', 'cup-soda', 'partner') ?>
<?php if (!$sodaMp && !$sodaBank): ?><div class="pbody pend"><p>Send me a message and I will share how you can send it.</p><a class="btn fill" href="<?= e($hubChat('I would like to buy you a soda. How can I send it?')) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?>Chat on WhatsApp</a></div>
<?php else: ?><form class="pbody msg" action="request.php" method="post" data-ajax data-soda novalidate><input type="hidden" name="what" value="soda">
<fieldset class="wide cups"><legend>How many sodas?</legend><?php foreach ([1, 2, 5, 10] as $hubN): ?><label><input type="radio" name="cups" value="<?= $hubN * $soda ?>"<?= $hubN === 2 ? ' checked' : '' ?>><span><?= icon('cup-soda') ?><b><?= $hubN ?></b><small>KES <?= number_format($hubN * $soda) ?></small></span></label><?php endforeach ?></fieldset>
<label class="wide">Or any other amount<span class="join"><b data-soda-cur>KES</b><input name="amount" type="number" inputmode="decimal" min="1" step="any" value="<?= 2 * $soda ?>" required></span></label>
<fieldset class="wide seg"><legend>How would you like to send it?</legend><?php foreach (array_filter(['mpesa' => $sodaMp ? ['M-Pesa', 'smartphone'] : null, 'bank' => $sodaBank ? ['Bank transfer', 'landmark'] : null]) as $hubV => [$hubT, $hubIc]): ?><label><input type="radio" name="method" value="<?= $hubV ?>"<?= $hubV === 'mpesa' || !$sodaMp ? ' checked' : '' ?>><span><?= icon($hubIc) . $hubT ?></span></label><?php endforeach ?></fieldset>
<?php if ($sodaMp): ?><label class="wide" data-for="mpesa">M-Pesa phone number<input name="phone" type="tel" autocomplete="tel" placeholder="0712 345 678" maxlength="20"><small>You will get a message on this phone asking for your PIN.</small></label><?php endif ?>
<?php if ($sodaBank): ?><div class="wide bank" data-for="bank"<?= $sodaMp ? ' hidden' : '' ?>><dl><?php foreach (['bank_name' => 'Bank', 'bank_holder' => 'Account name', 'bank_account' => 'Account number', 'bank_branch' => 'Branch', 'bank_swift' => 'SWIFT code'] as $hubK => $hubT) if (setting($hubK) !== ''): ?><div><dt><?= $hubT ?></dt><dd><?= e(setting($hubK)) ?></dd><button type="button" class="btn" data-copy="<?= e(setting($hubK)) ?>" aria-label="Copy <?= strtolower($hubT) ?>"><?= icon('copy') ?><span>Copy</span></button></div><?php endif ?></dl></div>
<label data-for="bank"<?= $sodaMp ? ' hidden' : '' ?>>Currency you sent<?= $curPick('soda-cur') ?></label><label data-for="bank"<?= $sodaMp ? ' hidden' : '' ?>>Transfer reference<input name="reference" maxlength="60"></label><?php endif ?>
<label class="wide">Your name <i>(optional)</i><input name="name" maxlength="120" autocomplete="name"></label><label class="wide">Message <i>(optional)</i><textarea name="message" rows="2" maxlength="500"></textarea></label><?= $trap ?>
<p class="note" role="status"></p><button class="btn fill wide" data-label-mpesa="Send KES {n}" data-label-bank="I have sent it"><?= icon('heart') ?><span><?= $sodaMp ? 'Send KES ' . number_format(2 * $soda) : 'I have sent it' ?></span></button></form>
<div class="pbody pend" data-wait hidden role="status"><span class="ring"><?= icon('smartphone') ?></span><h3></h3><p></p><button type="button" class="btn" data-again hidden><?= icon('refresh-cw') ?>Try again</button></div><?php endif ?></dialog>

<dialog id="proposal" class="popup p-proposal roomy" aria-labelledby="proposal-t"><?= $popHead('proposal', 'Project proposal', 'Tell me what you have in mind. I read every one.', 'file-pen-line', 'partner') ?>
<form class="pbody msg" action="request.php" method="post" data-ajax novalidate><input type="hidden" name="what" value="proposal">
<h3 class="wide step"><i>1</i>The project</h3>
<label>Name of the project<input name="title" required maxlength="190"></label><label>Type of project<select name="type"><?php foreach (PROPOSAL_TYPES as $hubT): ?><option value="<?= e($hubT) ?>"><?= $hubT ?></option><?php endforeach ?></select></label>
<label>Proposed start date<input name="start_on" type="date" required min="<?= date('Y-m-d') ?>"></label><label>How long will it take?<input name="duration" required maxlength="100" placeholder="e.g. 3 months"></label>
<h3 class="wide step"><i>2</i>Why it matters</h3>
<label class="wide">What is the project meant to achieve?<textarea name="goal" rows="3" required maxlength="5000"></textarea></label><label class="wide">What are the benefits, and for whom?<textarea name="benefits" rows="3" required maxlength="5000"></textarea></label>
<label class="wide">Anything else? <i>(optional)</i><textarea name="details" rows="2" maxlength="5000"></textarea></label><label class="wide">Budget <i>(optional)</i><span class="join"><?= $curPick('prop-cur') ?><input name="budget" type="number" inputmode="decimal" min="0" step="any"></span></label>
<h3 class="wide step"><i>3</i>About you</h3>
<label>Your name<input name="name" required maxlength="120" autocomplete="name"></label><label>Company <i>(optional)</i><input name="company" maxlength="190" autocomplete="organization"></label><label>Phone or WhatsApp<input name="phone" type="tel" maxlength="40" autocomplete="tel"></label><label>Email<input name="email" type="email" maxlength="190" autocomplete="email"></label><?= $trap ?>
<p class="note" role="status"></p><button class="btn fill"><?= icon('send') ?><span>Send proposal</span></button></form></dialog>

<dialog id="works" class="popup p-works<?= count($hubWork) > 2 ? ' roomy' : '' ?>" aria-labelledby="works-t"><?= $popHead('works', 'My projects', $hubWork ? 'Choose one to see more.' : 'Samples are on their way to this page.', 'briefcase', 'partner') ?>
<?php if ($hubWork): ?><div class="pbody pgrid"><?php foreach ($hubWork as $hubP): ?><a href="<?= e(page_link('project', $hubP['slug'])) ?>"><span class="shot"><?= item_pic($hubP, 'project', true) ?></span><b><?= e($hubP['title']) ?></b><small><?= e($hubP['category']) ?></small></a><?php endforeach ?></div>
<?php else: ?><div class="pbody pend"><p>I can send you samples of my work right now.</p><a class="btn fill" href="<?= e($hubChat('please share samples of your work.')) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?>Ask on WhatsApp</a></div><?php endif ?></dialog>
