<?php
/** How each pop-up form looks: two header colours, a line of help, and the fields tucked under "More details". */
const LOOKS = [
    'events' => ['#2563cf', '#4a33ab', 'Meetings, calls, travel: anything with a time.', ['end_at', 'repeat_until', 'notes']],
    'reminders' => ['#b4530a', '#a3263c', 'Remind yourself, or send a message to someone else on time.', ['notes', 'done']],
    'tasks' => ['#0b6fae', '#1f4fc0', 'One clear thing to get done.', ['repeats', 'notes', 'done']],
    'letters' => ['#5b3fc4', '#23389a', 'Printed on your own letterhead.', ['ref_no', 'to_title', 'to_org', 'to_address']],
    'outbox' => ['#0a6f8f', '#2b47b8', 'It goes out straight away, by SMS, email or both.', []],
    'news' => ['#0a6f8f', '#7a1fa8', 'Goes to everyone who asked for your updates.', []],
    'subscribers' => ['#0a6f8f', '#2f5a8f', 'Someone who wants to hear from you.', []],
    'notices' => ['#0a6f8f', '#4a33ab', 'Your own words, for every message of this kind.', []],
    'bookings' => ['#1b6fa8', '#0a7a58', 'A time set aside to talk.', ['minutes', 'notes']],
    'staff' => ['#3a4668', '#1f2a52', 'Their own login, and only the parts you choose.', []],
    'languages' => ['#7a1fa8', '#23389a', 'Leave a box empty to show the English.', []],
    'expenses' => ['#bd4d17', '#93264a', 'Record it now, while you remember.', []],
    'limits' => ['#a83a52', '#6b2a7a', 'Decide how much is enough. You will be told when you pass it.', []],
    'incomes' => ['#0b7f62', '#0a5672', 'Every payment that comes in.', []],
    'savings' => ['#087a74', '#1d5a9e', 'Name it, price it, and choose a date.', ['kept_in', 'notes', 'status']],
    'savings_entries' => ['#087a74', '#1d5a9e', 'Money going in, or coming out.', []],
    'debts_owe' => ['#a12f3f', '#5f2460', 'Write it down, then plan how to clear it.', ['interest', 'started_on', 'reason', 'notes', 'status']],
    'debts_owed' => ['#1c7a3d', '#0a5f6e', 'Keep track, and let the office remind them for you.', ['interest', 'started_on', 'reason', 'notes', 'status']],
    'payments' => ['#2f6f3c', '#0a5672', 'The balance updates by itself.', []],
    'installments' => ['#2f6f3c', '#0a5672', 'One step of the payment plan.', []],
    'plan' => ['#2f6f3c', '#1d5a9e', 'The balance is split into equal instalments.', []],
    'goals' => ['#7a3cc4', '#a32272', 'Where you want to be, and how you will get there.', ['status']],
    'goal_steps' => ['#7a3cc4', '#a32272', 'Small enough to finish.', []],
    'assets' => ['#8a5a12', '#7a2f3c', 'What you own, what it is worth, and its papers.', ['acquired_on', 'location', 'reference', 'notes']],
    'shares' => ['#5a45b8', '#8a2f92', 'Who receives this asset, and how much of it.', []],
    'beneficiaries' => ['#5a45b8', '#8a2f92', 'Someone you are building this for.', ['id_number', 'notes']],
    'family' => ['#b8326b', '#7a2fa0', 'Their birthday appears in your calendar.', ['email', 'location', 'notes']],
    'gallery' => ['#a12f87', '#4f37b0', 'Private. These photos never appear on the website.', []],
    'docs' => ['#0f5f8c', '#5a35b5', 'Send files to anyone. No sign in needed.', []],
    'links' => ['#b5254f', '#6a2fb0', 'One page with everything you want to share.', ['image', 'featured']],
    'cards' => ['#1d4f91', '#7a1fa8', 'Fill it in and watch the card take shape.', ['whatsapp', 'logo', 'plate', 'photo']],
    'services' => ['#c01f55', '#7a1fa8', 'Something clients can hire you for.', ['price_from', 'price_note', 'gallery', 'featured', 'slug', 'seo_title', 'seo_desc', 'sort']],
    'products' => ['#b4530f', '#8f1f5c', 'Something people can order from you.', ['price_from', 'price_note', 'featured', 'slug', 'seo_title', 'seo_desc', 'sort']],
    'quotes' => ['#a3560a', '#6d2f8f', 'Someone wants to know your price.', []],
    'proposals' => ['#8a4a12', '#2f5a8f', 'An idea someone wants to build with you.', []],
    'gifts' => ['#c23a1c', '#8f1f5c', 'A thank you from someone you helped.', []],
    'projects' => ['#1f5fb8', '#7a2fa0', 'Show off your best work.', ['challenge', 'solution', 'results', 'quote', 'quote_by', 'client', 'year', 'tools', 'link', 'slug', 'seo_title', 'seo_desc', 'sort']],
    'experience' => ['#4a3fb0', '#b02a66', 'A line on your resume.', ['sort']],
    'skills' => ['#0a6f8f', '#5a45b8', 'What you do well, and how well.', ['sort']],
    'clients' => ['#2d5f8f', '#23389a', 'Someone who trusted you with their work.', ['link', 'sort']],
    'testimonials' => ['#a8431c', '#b02a66', 'Kind words, in the client’s own voice.', ['sort']],
    'posts' => ['#334a9a', '#8a2f92', 'Share what you know.', ['slug', 'seo_title', 'seo_desc']],
    'site' => ['#c01f55', '#7a1fa8', 'Changes show on your website as soon as you save.', []],
    'account' => ['#3a4668', '#1f2a52', 'Only you can see these settings.', []],
];
/** Forms that need more room to write. */
const WIDE_FORMS = ['letters', 'posts', 'site', 'projects', 'services', 'products', 'proposals', 'cards', 'news', 'notices', 'languages'];
/** The amount comes first on these. */
const AMOUNT_FIRST = ['expenses', 'incomes', 'payments', 'installments', 'savings_entries', 'limits'];

/** Pictures for the choices. A list is shown as picture tiles when every choice has one. */
const CHOICE_ICONS = [
    'Food' => 'utensils', 'Transport' => 'car', 'Rent' => 'key-round', 'Bills and airtime' => 'zap', 'Internet and hosting' => 'wifi', 'Family' => 'heart', 'Health' => 'heart-pulse', 'Education' => 'book-open', 'Business' => 'briefcase', 'Giving' => 'gift', 'Fun' => 'party-popper', 'Debt payment' => 'receipt', 'Other' => 'ellipsis',
    'Shanfix Technology' => 'building-2', 'Web development' => 'code', 'Software project' => 'laptop', 'Graphic design' => 'pen-tool', 'Salary' => 'banknote', 'Investment' => 'chart-line', 'Debt repaid' => 'handshake',
    'Cash' => 'banknote', 'M-Pesa' => 'smartphone', 'Bank' => 'landmark', 'Card' => 'credit-card',
    'Meeting' => 'users', 'Client work' => 'briefcase', 'Call' => 'phone', 'Travel' => 'plane', 'Personal' => 'user',
    'Work' => 'laptop', 'Clients' => 'handshake', 'Money' => 'wallet', 'Learning' => 'book-open', 'Career' => 'award', 'Faith' => 'church',
    'Land' => 'map-pin', 'House' => 'house', 'Vehicle' => 'car', 'Bank or SACCO' => 'landmark', 'Shares' => 'chart-line', 'Insurance' => 'shield', 'Equipment' => 'monitor', 'Domain or website' => 'globe',
    'Code' => 'code', 'Website' => 'monitor', 'Software' => 'server', 'Design' => 'pen-tool', 'Branding' => 'palette', 'Mobile' => 'smartphone', 'Marketing' => 'megaphone', 'Package' => 'package',
    'A link' => 'link', 'A page on my website' => 'globe', 'A heading' => 'heading', 'Choose for me' => 'sparkles', 'Globe' => 'globe', 'WhatsApp' => 'whatsapp', 'Shop' => 'shopping-bag', 'Portfolio' => 'briefcase', 'Video' => 'video', 'Music' => 'music', 'Document' => 'file-text', 'Booking' => 'calendar-days', 'Location' => 'map-pin', 'Offer' => 'gift', 'Group' => 'users',
    'Web Development' => 'code', 'Graphic Design' => 'pen-tool',
    'Me' => 'user', 'Someone else' => 'send', 'Email' => 'mail', 'SMS' => 'smartphone', 'Email and SMS' => 'bell', 'SMS and email' => 'bell', 'Only show it in the office' => 'eye',
    'Deposit' => 'trending-up', 'Withdrawal' => 'trending-down', 'Dark' => 'moon', 'Light' => 'sun', 'Development' => 'code', 'Work experience' => 'briefcase', 'Education and training' => 'graduation-cap',
];

function is_popup(): bool { return ($_SERVER['HTTP_X_POPUP'] ?? '') === '1'; }

/** The form itself: coloured header, fields, buttons. */
function sheet(string $look, string $icon, string $title, string $action, string $body, string $save = 'Save', string $back = '?', string $extra = '', string $attrs = ''): string
{
    [$a, $b, $sub] = LOOKS[$look];
    $area = in_array($look, ['plan'], true) ? 'money' : ($look === 'account' ? 'plan' : area($look));
    return '<form method="post" enctype="multipart/form-data" class="sheet a-' . $area . (in_array($look, WIDE_FORMS, true) ? ' roomy' : '') . '" style="--g1:' . $a . ';--g2:' . $b . '" action="' . e($action) . '" ' . $attrs . '>' . csrf_field()
        . '<header class="sheet-head">' . icon($icon, 'mark') . '<span class="badge-i">' . icon($icon) . '</span><div><h2 id="sheet-title" tabindex="-1">' . e($title) . '</h2><p>' . e($sub) . '</p></div><a class="shut" data-close href="' . e($back) . '" aria-label="Close">' . icon('x') . '</a></header>'
        . '<div class="sheet-body"><p class="flash bad" role="alert" data-problem hidden></p><div class="form">' . $body . '</div></div>'
        . '<footer class="sheet-foot"><a class="btn" data-close href="' . e($back) . '">Cancel</a>' . $extra . '<button class="btn primary">' . icon($save === 'Send now' ? 'send' : 'check') . e($save) . '</button></footer></form>';
}

/** Show a form: alone when the page asked for a pop-up, otherwise over the page it belongs to. */
function pop(string $html, string $back): void
{
    if (is_popup()) { header('X-Popup: 1'); echo $html; return; }
    $GLOBALS['sheet'] = [$html, $back];
    parse_str(ltrim(strtok($back, '#'), '?'), $g);
    $_GET = $g;
    $p = $g['p'] ?? 'dashboard';
    $user = row('SELECT * FROM {users} WHERE id=?', [$_SESSION['uid']]);
    if ($p === 'account') { view('account', compact('user'), 'Settings'); return; }
    if ($p === 'site') { site(false); return; }
    if ($p === 'staff') { view('people', [], 'People'); return; }
    if ($p === 'languages') { view('languages', [], 'Languages'); return; }
    if ($p === 'notices') { notices_page(false, in_array($g['a'] ?? '', ['see'], true) ? 'see' : 'list'); return; }
    if ($p === 'outbox') { view('outbox', [], 'SMS and email'); return; }
    $m = module($p);
    if (!$m) { view('dashboard', compact('user'), 'Today'); return; }
    if (($g['a'] ?? '') === 'view' && $m['children'] && ($rec = find($m, (int) ($g['id'] ?? 0)))) { view('view', compact('m', 'rec'), $rec[array_key_first($m['fields'])]); return; }
    if (($g['a'] ?? '') === 'view' && isset($m['detail']) && ($rec = find($m, (int) ($g['id'] ?? 0)))) { view($m['detail'], compact('m', 'rec'), $rec['title'] ?? $rec['item'] ?? ($rec['name'] ?: 'Soda')); return; }
    view($m['view'] ?? 'list', compact('m'), $m['title']);
}

function note(string $icon, string $html, string $tone = ''): string { return '<p class="sheet-note wide ' . $tone . '">' . icon($icon) . "<span>$html</span></p>"; }

/** Buttons that fill in a field. @param array<string,string|float> $set label => value */
function quick(string $f, array $set): string
{
    $h = '<div class="quick-set">';
    foreach ($set as $l => $v) $h .= '<button type="button" data-set="' . e($f) . '" data-value="' . e($v) . '">' . e($l) . '</button>';
    return "$h</div>";
}

/** Shortcuts under date and amount fields. */
function shortcuts(array $m, array $rec): array
{
    $day = fn(string $s) => date('Y-m-d', strtotime($s));
    $at = fn(string $s) => date('Y-m-d\TH:i', strtotime($s));
    $times = ['In 1 hour' => $at('+1 hour')] + ((int) date('G') < 18 ? ['This evening' => $at('today 19:00')] : []) + ['Tomorrow 8:00' => $at('tomorrow 08:00'), 'Next Monday' => $at('next monday 08:00')];
    $due = ['In a week' => $day('+7 day'), 'End of month' => date('Y-m-t'), 'In 3 months' => $day('+3 month')];
    $s = match ($m['key']) {
        'expenses' => ['spent_on' => ['Today' => $day('today'), 'Yesterday' => $day('yesterday')]], 'incomes' => ['received_on' => ['Today' => $day('today'), 'Yesterday' => $day('yesterday')]],
        'tasks' => ['task_date' => ['Today' => $day('today'), 'Tomorrow' => $day('tomorrow'), 'Next week' => $day('+7 day')]],
        'reminders' => ['due_at' => $times], 'events', 'bookings' => ['start_at' => $times], 'debts_owe', 'debts_owed' => ['due_date' => $due],
        'docs' => ['expires_on' => ['1 week' => $day('+7 day'), '1 month' => $day('+1 month'), '3 months' => $day('+3 month')]],
        'savings' => ['target_date' => ['6 months' => $day('+6 month'), '1 year' => $day('+1 year')]], 'goals' => ['target_date' => ['1 year' => $day('+1 year'), '3 years' => $day('+3 year'), '5 years' => $day('+5 year')]],
        default => [],
    };
    if ($m['key'] === 'payments' && !$rec['id'] && ($d = row('SELECT * FROM {debts} WHERE id=?', [$rec['debt_id']]))) {
        $st = debt_state($d);
        if ($st['next'] && $st['next']['remaining'] < $st['balance']) $s['amount']['Next instalment, ' . money($st['next']['remaining'], $d['currency'])] = $st['next']['remaining'];
        if ($st['balance'] > 0) $s['amount']['Full balance, ' . money($st['balance'], $d['currency'])] = $st['balance'];
    }
    if ($m['key'] === 'shares' && ($left = 100 - (float) val('SELECT COALESCE(SUM(percent),0) FROM {shares} WHERE asset_id=? AND id<>?', [$rec['asset_id'], $rec['id']])) > 0) $s['percent']["All that is left, $left%"] = $left;
    return $s;
}

/** A line of context above the fields. */
function context_note(array $m, array $rec): string
{
    if ($m['key'] === 'expenses' && !$rec['id']) foreach (limit_status() as $l) if ($l['period'] === 'daily' && $l['category'] === '') {
        $left = $l['amount'] - $l['spent'];
        return note('gauge', $left >= 0 ? '<b>' . e(money($left)) . '</b> left to spend today' : 'You are <b>' . e(money(-$left)) . '</b> over today’s limit', $left >= 0 ? '' : 'bad');
    }
    if ($m['key'] === 'savings_entries' && ($s = row('SELECT * FROM {savings} WHERE id=?', [$rec['saving_id']]))) return note('piggy-bank', '<b>' . e(money(saving_total((int) $s['id']), $s['currency'])) . '</b> of ' . e(money($s['target'], $s['currency'])) . ' saved for ' . e($s['name']));
    if ($m['key'] === 'payments' && ($d = row('SELECT * FROM {debts} WHERE id=?', [$rec['debt_id']]))) return note('hand-coins', '<b>' . e(money(debt_state($d)['balance'], $d['currency'])) . '</b> ' . ($d['direction'] === 'owe' ? 'left to pay ' : 'still owed by ') . e($d['person']));
    return '';
}
