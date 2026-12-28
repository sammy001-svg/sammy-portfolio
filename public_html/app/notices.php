<?php
/**
 * Every notification the website and office can send, by email and SMS.
 * "me" goes to the owner, "them" to other people. The words and the way each one is
 * sent can be changed in the office under Notifications; what is here is the starting point.
 */
const WAYS = ['none' => 'Off', 'email' => 'Email', 'sms' => 'SMS', 'both' => 'Email and SMS'];
const WAYS_THEM = ['none' => 'Off', 'auto' => 'Email, else SMS', 'email' => 'Email only', 'sms' => 'SMS only', 'both' => 'Email and SMS'];
/** What to tell someone when I move their request along. */
const STATUS_NOTICES = ['quotes' => ['quoted' => 'quote_ready', 'won' => 'quote_won'], 'proposals' => ['talking' => 'proposal_talking', 'accepted' => 'proposal_accepted', 'declined' => 'proposal_declined'], 'gifts' => ['paid' => 'soda_thanks'], 'bookings' => ['cancelled' => 'booking_off']];

/** @return array<string,array> for, group, icon, title, when, by ("own" is chosen on each record), subject, body, sms, tags with samples, rows, button, colours */
function notices(): array
{
    static $all = null;
    if ($all) return $all;
    $day = ['#2563cf', '#4a33ab']; $cash = ['#0b7f62', '#0a5672']; $web = ['#c01f55', '#7a1fa8']; $shop = ['#b4530f', '#8f1f5c']; $safe = ['#3a4668', '#1f2a52'];
    $n = fn(string $for, string $group, string $icon, array $c, string $title, string $when, string $by, string $subject, string $body, string $sms, array $tags = [], array $rows = [], string $button = '', string $why = '') => compact('for', 'group', 'icon', 'c', 'title', 'when', 'by', 'subject', 'body', 'sms', 'tags', 'rows', 'button', 'why');
    return $all = [
        // ---------- For me ----------
        'digest' => $n('me', 'My day', 'sun', $day, 'Morning summary', 'Every morning, at the hour set in Settings', 'email', 'Your day, {date}', '{list}', '{short}', ['date' => 'Monday 4 January', 'list' => "## Today\n- 09:00 Client meeting\n- Send the invoice\n\n## Coming up this week\n- Wed 6 Jan Pay rent", 'short' => 'Today: 09:00 Client meeting; Send the invoice.'], [], 'Open my office'),
        'reminder' => $n('me', 'My day', 'bell', $day, 'My reminders', 'At the time of each reminder', 'own', 'Reminder: {title}', 'It is time for this: **{title}**.', 'Reminder: {title}, {date}.', ['title' => 'Renew the domain', 'date' => '4 Jan 09:00'], ['When' => 'Monday 4 January 2027, 09:00'], 'Open my reminders'),
        'event' => $n('me', 'My day', 'calendar-clock', $day, 'Schedule', 'Before each entry that has a reminder', 'own', '{title} at {time}', '**{title}** is coming up.', '{title}, {date}. {place}', ['title' => 'Client meeting', 'time' => '14:30, 4 Jan', 'date' => 'Mon 4 Jan 14:30', 'place' => 'Westlands'], ['When' => 'Monday 4 January 2027, 14:30', 'Place' => 'Westlands'], 'Open my calendar'),
        'birthday' => $n('me', 'My day', 'cake', ['#b8326b', '#7a2fa0'], 'Family birthdays', 'The day before', 'email', '{person} has a birthday tomorrow', 'Tomorrow, {date}, is **{person}**’s birthday.', 'Tomorrow is {person}\'s birthday.', ['person' => 'Jane', 'date' => '5 January'], [], 'Open family'),
        'booking_soon' => $n('me', 'My day', 'phone', $day, 'A call is starting', '30 minutes before a call someone booked', 'email', 'Call with {person} at {short}', 'Your call with **{person}** starts soon.', 'Call with {person} soon: {short}, {how}, {contact}.', ['person' => 'Ann Otieno', 'short' => 'Mon 4 Jan, 14:30', 'how' => 'WhatsApp call', 'contact' => '0712 345 678', 'when' => 'Monday 4 January 2027, 14:30', 'topic' => 'A website for my shop'], ['When' => 'Monday 4 January 2027, 14:30', 'How' => 'WhatsApp call', 'Phone' => '0712 345 678'], 'Open this call'),
        'report' => $n('me', 'My money', 'chart-column', $cash, 'Monthly money report', 'On the first day of each month, for the month before', 'email', 'Your money in {month}', 'In **{month}** you received **{in}** and spent **{out}**. That leaves {left}.', '{month}: income {in}, spending {out}, left {left}.', ['month' => 'December 2026', 'in' => 'KES 120,000', 'out' => 'KES 84,500', 'left' => 'KES 35,500'], ['Income' => 'KES 120,000', 'Spending' => 'KES 84,500', 'Left over' => 'KES 35,500'], 'Open the report'),
        'pay_due' => $n('me', 'My money', 'hand-coins', $cash, 'Payments I owe', '3 days before, on the day, then every week while it is late', 'email', 'Pay {person}: {amount}', 'Your payment of **{amount}** to **{person}** {due}.', 'Pay {person} {amount}. It {due}. Balance {balance}.', ['person' => 'Equity Bank', 'amount' => 'KES 5,000', 'due' => 'is due on 4 Jan 2027', 'balance' => 'KES 40,000'], ['Amount' => 'KES 5,000', 'Balance' => 'KES 40,000'], 'Open this debt'),
        'limit' => $n('me', 'My money', 'gauge', ['#a83a52', '#6b2a7a'], 'Over a spending limit', 'When spending passes a limit, once each day, week or month', 'email', 'Over your limit: {limit}', 'You have spent **{spent}** on {limit}. Your limit is {amount}.', 'Over your limit. {limit}: {spent} of {amount}.', ['limit' => 'All spending today', 'spent' => 'KES 3,400', 'amount' => 'KES 3,000'], ['Spent' => 'KES 3,400', 'Limit' => 'KES 3,000'], 'See my spending'),
        'message_new' => $n('me', 'My website', 'inbox', $web, 'New message', 'When someone uses the contact form', 'email', 'Website message from {person}', '**{person}** sent you a message from your website.', 'Website message from {person}, {contact}: {text}', ['person' => 'Ann Otieno', 'contact' => '0712 345 678', 'text' => 'I need a website for my shop.'], ['Phone' => '0712 345 678', 'Email' => 'ann@example.com'], 'Open messages'),
        'quote_new' => $n('me', 'My website', 'receipt', $shop, 'New quote request', 'When someone asks for a quotation', 'email', 'Quote request: {item}', '**{person}** wants a quotation for **{item}**.', 'Quote request from {person}, {contact}: {item}. {short}', ['person' => 'Ann Otieno', 'item' => 'Business cards', 'contact' => '0712 345 678', 'short' => '200 pieces, budget KES 3,000'], ['Pieces' => '200', 'Budget' => 'KES 3,000', 'Phone' => '0712 345 678'], 'Reply in my office'),
        'proposal_new' => $n('me', 'My website', 'handshake', $shop, 'New project proposal', 'When someone sends a proposal', 'email', 'Project proposal: {title}', '**{person}** sent you a proposal for **{title}**.', 'Proposal from {person}, {contact}: {title}.', ['person' => 'Ben Kamau', 'title' => 'Shop app', 'contact' => '0712 345 678'], ['Type' => 'Software or app', 'Start' => '1 Feb 2027', 'Takes' => '3 months'], 'Read the proposal'),
        'booking_new' => $n('me', 'My website', 'calendar-clock', $day, 'New call booked', 'When someone books a call on your website', 'email', 'Call booked: {person}, {short}', '**{person}** booked a call with you for **{when}**.', '{person} booked a call: {short}, {how}, {contact}. {topic}', ['person' => 'Ann Otieno', 'when' => 'Monday 4 January 2027, 14:30', 'short' => 'Mon 4 Jan, 14:30', 'how' => 'WhatsApp call', 'contact' => '0712 345 678', 'topic' => 'A website for my shop'], ['When' => 'Monday 4 January 2027, 14:30', 'How' => 'WhatsApp call', 'Phone' => '0712 345 678'], 'Open this call'),
        'booking_gone' => $n('me', 'My website', 'x', $safe, 'Call cancelled by the visitor', 'When someone cancels the call they booked', 'email', 'Cancelled: call with {person}, {short}', '**{person}** cancelled the call on **{when}**. The time is free again.', '{person} cancelled the call on {short}.', ['person' => 'Ann Otieno', 'when' => 'Monday 4 January 2027, 14:30', 'short' => 'Mon 4 Jan, 14:30'], ['When' => 'Monday 4 January 2027, 14:30'], 'Open this call'),
        'soda_new' => $n('me', 'My website', 'cup-soda', ['#b93a12', '#8f1742'], 'Someone bought you a soda', 'When M-Pesa confirms it, or someone says they sent it by bank', 'email', '{person} bought you a soda', '**{person}** sent you **{amount}** by {method}. {check}', '{person} sent you {amount} by {method}. {check}', ['person' => 'Ann', 'amount' => 'KES 500', 'method' => 'M-Pesa', 'check' => ''], ['Amount' => 'KES 500', 'Reference' => 'TLX1ABC234'], 'See it in my office'),
        'doc_open' => $n('me', 'My website', 'folder-open', $web, 'Shared document opened', 'The first time someone opens a link you shared', 'email', 'Opened: {title}', 'Someone opened **{title}** for the first time.', 'Your shared document "{title}" was opened.', ['title' => 'Website proposal'], ['When' => '4 Jan 2027, 09:12'], 'See the share'),
        'sign_in' => $n('me', 'Safety', 'shield', $safe, 'New device signed in', 'When your office is opened on a phone or computer it has not seen before', 'email', 'New sign in to your office', 'Your office was opened on a new device. If this was not you, change your password in Settings now. That signs out every device.', 'New sign in to your office, {device}, {date}. Not you? Change your password now.', ['device' => 'Chrome on Windows', 'date' => '4 Jan 09:12'], ['Device' => 'Chrome on Windows', 'When' => '4 Jan 2027, 09:12', 'Address' => '102.0.0.1'], 'Open settings'),
        'sms_low' => $n('me', 'Safety', 'smartphone', $safe, 'SMS units running low', 'Once a week while there are fewer than 50 units left', 'email', 'Only {units} SMS units left', 'Your Shanfix SMS account has **{units}** units left. Top it up so your messages keep going out.', 'Only {units} SMS units left. Top up Shanfix SMS.', ['units' => '32']),
        // ---------- For other people ----------
        'message_thanks' => $n('them', 'Thank you replies', 'inbox', $web, 'Message received', 'Right after someone uses the contact form', 'auto', 'I received your message', "Hello {name},\n\nThank you for your message. I have received it and will get back to you soon.", 'Hello {name}, thank you for your message. I will get back to you soon. {me}', [], [], 'Visit my website', 'You used the contact form on my website.'),
        'quote_thanks' => $n('them', 'Thank you replies', 'receipt', $shop, 'Quote request received', 'Right after someone asks for a quotation', 'auto', 'I received your quote request', "Hello {name},\n\nThank you for asking about **{item}**. I am working out the price and will send you a quotation.", 'Hello {name}, thank you for asking about {item}. I will send you a quotation soon. {me}', ['item' => 'Business cards'], ['Pieces' => '200', 'Your budget' => 'KES 3,000'], 'Visit my marketplace', 'You asked for a quotation on my website.'),
        'proposal_thanks' => $n('them', 'Thank you replies', 'handshake', $shop, 'Proposal received', 'Right after someone sends a proposal', 'auto', 'I received your proposal', "Hello {name},\n\nThank you for your project proposal. I will read it carefully and get back to you.", 'Hello {name}, thank you for your project proposal. I will read it and get back to you. {me}', [], ['Type' => 'Software or app', 'Proposed start' => '1 Feb 2027'], 'See my work', 'You sent a project proposal on my website.'),
        'soda_thanks' => $n('them', 'Thank you replies', 'cup-soda', ['#b93a12', '#8f1742'], 'Thank you for the soda', 'When a soda is paid', 'sms', 'Thank you for the soda', "Hello {name},\n\nYour **{amount}** arrived. Thank you, I appreciate it.", 'Hello {name}, your {amount} arrived. Thank you for the soda! {me}', ['amount' => 'KES 500'], ['Amount' => 'KES 500'], '', 'You bought me a soda on my website.'),
        'quote_ready' => $n('them', 'Requests and proposals', 'receipt', $shop, 'Quotation ready', 'When you mark a request as Quoted', 'auto', 'Your quotation for {item}', "Hello {name},\n\nYour quotation for **{item}** is ready. {price}\n\nReply to me on WhatsApp to go ahead or to ask a question.", 'Hello {name}, your quotation for {item} is ready. {price} Call or WhatsApp {phone}. {me}', ['item' => 'Business cards', 'price' => 'The price is KES 2,800.', 'phone' => '+254 700 000 000'], ['Price' => 'KES 2,800', 'Pieces' => '200'], 'Reply on WhatsApp', 'You asked for a quotation on my website.'),
        'quote_won' => $n('them', 'Requests and proposals', 'circle-check', $cash, 'Order confirmed', 'When you mark a request as Won', 'auto', 'Your order is confirmed: {item}', "Hello {name},\n\nThank you for your order. **{item}** is confirmed and I am starting on it. I will tell you when it is ready.", 'Hello {name}, your order for {item} is confirmed. I will tell you when it is ready. {me}', ['item' => 'Business cards'], ['Price' => 'KES 2,800'], 'Reply on WhatsApp', 'You ordered this from me.'),
        'proposal_talking' => $n('them', 'Requests and proposals', 'message-square', $day, 'Let us talk about your proposal', 'When you mark a proposal as Talking', 'auto', 'Let us talk about {title}', "Hello {name},\n\nI have read your proposal, **{title}**, and I would like to talk about it. When is a good time for you?", 'Hello {name}, I have read your proposal "{title}" and would like to talk. When is a good time? WhatsApp {phone}. {me}', ['title' => 'Shop app', 'phone' => '+254 700 000 000'], [], 'Reply on WhatsApp', 'You sent a project proposal on my website.'),
        'proposal_accepted' => $n('them', 'Requests and proposals', 'circle-check', $cash, 'Proposal accepted', 'When you mark a proposal as Accepted', 'auto', 'I accept your proposal: {title}', "Hello {name},\n\nGood news. I would like to go ahead with **{title}**. I will contact you to agree on the next steps.", 'Hello {name}, good news: I would like to go ahead with "{title}". I will contact you about the next steps. {me}', ['title' => 'Shop app'], ['Proposed start' => '1 Feb 2027'], 'Reply on WhatsApp', 'You sent a project proposal on my website.'),
        'proposal_declined' => $n('them', 'Requests and proposals', 'x', $safe, 'Proposal declined', 'When you mark a proposal as Declined', 'none', 'About your proposal: {title}', "Hello {name},\n\nThank you for sending me **{title}**. I am not able to take it on at this time. I wish you well with it, and you are welcome to write again.", 'Hello {name}, thank you for your proposal "{title}". I am not able to take it on at this time. I wish you well with it. {me}', ['title' => 'Shop app'], [], '', 'You sent a project proposal on my website.'),
        'booking_ok' => $n('them', 'Booked calls', 'calendar-clock', $day, 'Call booked', 'Right after someone books a call', 'auto', 'Your call is booked: {short}', "Hello {name},\n\nYour call with {me} is booked for **{when}**, {zone}. I will call you.\n\nUse the button to add it to your calendar or to cancel it.", 'Hello {name}, your call with {me} is booked: {short}, {zone}. See or cancel it: {link}', ['when' => 'Monday 4 January 2027, 14:30', 'short' => 'Mon 4 Jan, 14:30', 'zone' => 'Nairobi time', 'how' => 'WhatsApp call', 'link' => 'https://example.com/book-1a2b3c'], ['When' => 'Monday 4 January 2027, 14:30, Nairobi time', 'How' => 'WhatsApp call', 'Lasts' => '30 minutes'], 'See or cancel this call', 'You booked a call on my website.'),
        'booking_remind' => $n('them', 'Booked calls', 'bell', $day, 'Call reminder', 'About 3 hours before the call', 'auto', 'Our call today at {short}', "Hello {name},\n\nThis is a reminder of our call: **{when}**, {zone}.\n\nIf the time no longer suits you, use the button to cancel it.", 'Hello {name}, a reminder of your call with {me}: {short}, {zone}. To cancel: {link}', ['when' => 'Monday 4 January 2027, 14:30', 'short' => 'Mon 4 Jan, 14:30', 'zone' => 'Nairobi time', 'how' => 'WhatsApp call', 'link' => 'https://example.com/book-1a2b3c'], ['When' => 'Monday 4 January 2027, 14:30, Nairobi time', 'How' => 'WhatsApp call'], 'See or cancel this call', 'You booked a call on my website.'),
        'booking_moved' => $n('them', 'Booked calls', 'refresh-cw', $cash, 'Call moved to a new time', 'When you change the time of a call and tick the box to tell them', 'auto', 'New time for our call: {short}', "Hello {name},\n\nI have moved our call to **{when}**, {zone}.\n\nIf that does not suit you, use the button to cancel it and choose another time.", 'Hello {name}, our call has moved to {short}, {zone}. {me}. To cancel: {link}', ['when' => 'Monday 4 January 2027, 14:30', 'short' => 'Mon 4 Jan, 14:30', 'zone' => 'Nairobi time', 'how' => 'WhatsApp call', 'link' => 'https://example.com/book-1a2b3c'], ['When' => 'Monday 4 January 2027, 14:30, Nairobi time', 'How' => 'WhatsApp call'], 'See or cancel this call', 'You have a call booked with me.'),
        'booking_off' => $n('them', 'Booked calls', 'x', $safe, 'Call cancelled', 'When you mark a call as Cancelled', 'auto', 'Our call on {short} is cancelled', "Hello {name},\n\nI am sorry, I have to cancel our call on **{when}**. Please choose another time that suits you.", 'Hello {name}, sorry, I have to cancel our call on {short}. Please choose another time or call {phone}. {me}', ['when' => 'Monday 4 January 2027, 14:30', 'short' => 'Mon 4 Jan, 14:30', 'phone' => '+254 700 000 000'], ['When' => 'Monday 4 January 2027, 14:30, Nairobi time'], 'Choose another time', 'You had a call booked with me.'),
        'debt_due' => $n('them', 'Money', 'hand-coins', $cash, 'Payment reminder', '3 days before, on the day, then every week while it is late', 'own', 'Payment reminder', "Hello {name},\n\nThis is a friendly reminder that **{amount}** {due}.\n\nKindly let me know when you will be able to pay. Thank you.", 'Hello {name}, this is {me}. A friendly reminder that {amount} {due}. The balance is {balance}. Kindly let me know when you will be able to pay. Thank you.', ['amount' => 'KES 5,000', 'due' => 'is due on 4 Jan 2027', 'balance' => 'KES 20,000'], ['Amount' => 'KES 5,000', 'Balance' => 'KES 20,000'], '', 'You have an unpaid balance with me.'),
        'debt_paid' => $n('them', 'Money', 'circle-check', $cash, 'Payment received', 'When you record a payment and tick the box to tell them', 'own', 'I received your payment', "Hello {name},\n\nI have received your payment of **{amount}**. {left} Thank you.", 'Hello {name}, I have received your {amount}. {left} Thank you. {me}', ['amount' => 'KES 5,000', 'left' => 'The balance is KES 15,000.'], ['Received' => 'KES 5,000', 'Balance' => 'KES 15,000'], '', 'You made a payment to me.'),
        'reminder_other' => $n('them', 'Reminders and updates', 'calendar-clock', $day, 'Reminders for other people', 'At the time of each reminder, when you did not write your own message', 'own', '{title}', "Hello {name},\n\nThis is a reminder from {me}: **{title}**.", 'Hello {name}, this is a reminder from {me}: {title}.', ['title' => 'Our meeting is tomorrow at 10:00'], [], '', ''),
        'news_confirm' => $n('them', 'Reminders and updates', 'megaphone', $web, 'Confirm sign up for updates', 'When someone asks for your news on the website', 'own', 'Confirm that you want my updates', "Hello {name},\n\nPress the button to get news and offers from {me}. If you did not ask for this, ignore this email and nothing more will be sent.", 'To get updates from {me}, open {link} - If you did not ask, ignore this.', ['link' => 'https://example.com/updates-1s0a1b2c'], [], 'Yes, send me updates', 'Someone entered your address on my website.'),
    ];
}

/** One notification with my own wording on top. */
function notice_def(string $key): array
{
    $d = notices()[$key]; $mine = json_decode(setting("n_$key"), true) ?: [];
    foreach (['subject', 'body', 'sms'] as $k) if (($mine[$k] ?? '') !== '') $d[$k] = $mine[$k];
    return $d;
}
/** How it is sent. Older settings still count until this one is changed. */
function notice_by(string $key): string
{
    $by = (json_decode(setting("n_$key"), true) ?: [])['by'] ?? '';
    $d = notices()[$key]['by'];
    if ($by !== '' || $d === 'own') return $by ?: $d;
    if ($key === 'digest') return setting('digest_on') === '1' ? setting('digest_by', 'email') : 'none';
    return in_array($key, ['quote_new', 'proposal_new', 'soda_new'], true) ? setting('lead_by', $d) : $d;
}
function notice_tags(string $key): array { return array_keys(['name' => 1] + notices()[$key]['tags'] + ['me' => 1, 'company' => 1]); }

/** Puts the details into the words. Marks typed by a visitor cannot change how an email looks. */
function fill_in(string $t, array $v, bool $mail): string
{
    $m = [];
    foreach ($v as $k => $x) $m['{' . $k . '}'] = $mail && $k !== 'list' ? trim(preg_replace('/[*\[\]#\s]+/u', ' ', (string) $x)) : (string) $x;
    $t = strtr($t, $m);
    return trim(preg_replace(['/ {2,}/', '/ +([.,])/', '/(?<!\.)\.{2}(?!\.)/', '/^[ \t]+|[ \t]+$/m'], [' ', '$1', '.', ''], $t));
}
/** @return array{0:string,1:string,2:string} subject, email text and SMS */
function notice_words(string $key, array $v): array
{
    $d = notice_def($key); $v += ['me' => setting('name'), 'company' => setting('company')];
    return [str_replace("\n", ' ', fill_in($d['subject'], $v, true)), fill_in($d['body'], $v, true), sms_text(fill_in($d['sms'], $v, false))];
}
/** A first name that is safe to repeat back to a stranger's phone or inbox. */
function first_name(string $n): string
{
    $f = preg_replace('/[^\p{L}\'’-]/u', '', explode(' ', trim($n))[0]);
    return $f !== '' && mb_strlen($f) <= 20 ? $f : 'there';
}

/**
 * Send a notification. $origin makes it unique, so it only ever goes out once.
 * $x adds to the email: rows (label => value), quote (their own words), button [label, address], reply (reply-to), text (replaces the words), stop.
 * 'open' marks replies that anyone on the internet can set off: those are limited.
 * @return int[] outbox ids
 */
function notice(string $key, array $v, string $origin, ?array $who = null, array $x = [], ?string $by = null, string $problem = ''): array
{
    $d = notice_def($key); $by ??= notice_by($key); $me = $d['for'] === 'me';
    if (in_array($by, ['none', 'own', ''], true)) return [];
    $who ??= ['name' => setting('name'), 'phone' => my_phone(), 'email' => setting('notify_email')];
    [$subject, $body, $sms] = notice_words($key, $v + ['name' => first_name($who['name'])]);
    if (($x['text'] ?? '') !== '') { $body = $x['text']; $sms = sms_text($x['text']); }
    $open = !empty($x['open']); $mail = filter_var($who['email'], FILTER_VALIDATE_EMAIL) !== false;
    $ways = match ($by) { 'both' => ['email', 'sms'], 'auto' => [$mail ? 'email' : 'sms'], default => [$by] };
    if ($me && in_array('sms', $ways, true) && !sms_ready()) $ways = ['email']; // better late in the inbox than not at all
    $extra = array_filter(['k' => $key, 'rows' => array_filter($x['rows'] ?? [], fn($r) => (string) $r !== ''), 'quote' => $x['quote'] ?? '', 'button' => $x['button'] ?? null, 'reply' => $x['reply'] ?? '', 'stop' => $x['stop'] ?? '']);
    $ids = [];
    foreach ($ways as $ch) {
        $to = $ch === 'sms' ? $who['phone'] : $who['email'];
        if ($to === '' || ($open && !may_reply($ch, $to))) continue;
        if ($id = queue_msg($ch, $to, $who['name'], $subject, $ch === 'sms' ? $sms : $body, "$origin:$ch", $problem, $ch === 'sms' ? [] : $extra)) $ids[] = $id;
    }
    return $ids;
}

/** At most three automatic replies a day to one address, and a daily limit on automatic SMS, so nobody can use the website to bother others or spend my units. */
function may_reply(string $ch, string $to): bool
{
    $since = date('Y-m-d H:i:s', time() - 86400);
    if ($ch === 'sms' && (!sms_ready() || !($to = msisdn($to)))) return false;
    if (val("SELECT COUNT(*) FROM {outbox} WHERE to_addr=? AND origin LIKE 'auto:%' AND created_at>?", [$to, $since]) >= 3) return false;
    return $ch !== 'sms' || val("SELECT COUNT(*) FROM {outbox} WHERE channel='sms' AND origin LIKE 'auto:%' AND created_at>?", [$since]) < (int) setting('sms_open_max', '30');
}

/** Send what is waiting once the visitor has their answer. Where the server cannot do that, the timed job sends it. */
function send_soon(): void
{
    static $once = false;
    if ($once) return;
    $once = true;
    register_shutdown_function(function () {
        try {
            if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
            if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
            elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
            elseif (strtotime(setting('cron_last') ?: '2000-01-01') > time() - 1200) return;
            ignore_user_abort(true);
            send_waiting(4);
        } catch (Throwable $x) { error_log((string) $x); }
    });
}

function office_link(string $q): string { return base_url() . "/office/$q"; }
function chat_link(string $text): string { return setting('phone1') !== '' ? wa(setting('phone1'), $text) : base_url() . '/'; }

/** Told when my office opens on a phone or computer it has not seen before. */
function watch_device(array $u): void
{
    $ok = hash_hmac('sha256', "device:{$u['id']}", (string) config('cron_key')); $new = !in_array($ok, $was = array_filter(explode('.', is_string($_COOKIE['device_pf'] ?? null) ? $_COOKIE['device_pf'] : '')), true);
    setcookie('device_pf', implode('.', array_slice(array_unique([$ok, ...$was]), 0, 6)), // several people may share one computer
         ['expires' => time() + 31536000, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https()]);
    if (!$new) return;
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? ''; $app = 'A browser'; $on = 'an unknown device';
    foreach (['Edg' => 'Edge', 'OPR' => 'Opera', 'SamsungBrowser' => 'Samsung Internet', 'Firefox' => 'Firefox', 'Chrome' => 'Chrome', 'CriOS' => 'Chrome', 'Safari' => 'Safari'] as $k => $l) if (str_contains($ua, $k)) { $app = $l; break; }
    foreach (['iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android', 'Windows' => 'Windows', 'Macintosh' => 'Mac', 'Linux' => 'Linux'] as $k => $l) if (str_contains($ua, $k)) { $on = $l; break; }
    notice('sign_in', ['device' => "$app on $on", 'date' => date('j M H:i')], 'signin:' . date('YmdHis'), null, ['rows' => ['Person' => $u['owner'] ? '' : ($u['name'] ?: $u['username']), 'Device' => "$app on $on", 'When' => date('j M Y, H:i'), 'Address' => $_SERVER['REMOTE_ADDR'] ?? ''], 'button' => ['Open settings', office_link('?p=account')]]);
    send_soon();
}

/** Tell someone that their request moved along. $r is the record. */
function status_notice(string $table, array $r, string $status, ?string $by = null): array
{
    $key = STATUS_NOTICES[$table][$status] ?? '';
    if ($key === '') return [];
    if ($table === 'bookings') return book_tell($r, $key, "$key:{$r['id']}:" . date('YmdHi', strtotime($r['start_at'])), [], $by);
    $who = ['name' => $r['name'], 'phone' => $r['phone'], 'email' => $r['email'] ?? ''];
    $price = (float) ($r['offer'] ?? 0) > 0 ? money($r['offer'], $r['currency']) : '';
    $what = $r['item'] ?? $r['title'] ?? '';
    $rows = $table === 'quotes' ? ['Price' => $price, 'Pieces' => (float) $r['quantity'] > 0 ? (float) $r['quantity'] : ''] : ($table === 'proposals' && $status === 'accepted' ? ['Proposed start' => d($r['start_on'])] : ($table === 'gifts' ? ['Amount' => money($r['amount'], $r['currency']), 'Reference' => $r['reference']] : []));
    return notice($key, ['item' => $what, 'title' => $what, 'price' => $price !== '' ? "The price is $price." : '', 'phone' => setting('phone1'), 'amount' => $table === 'gifts' ? money($r['amount'], $r['currency']) : ''],
        "$key:{$r['id']}" . ($price !== '' && $status === 'quoted' ? ':' . (float) $r['offer'] : ''), $who, ['rows' => $rows] + ($table === 'gifts' ? [] : ['button' => ['Reply on WhatsApp', chat_link('Hello ' . setting('name') . ", this is about $what.")]]), $by);
}

// ---------- People who asked for my updates ----------

/** The secret end of a link that confirms or stops updates. "e" is for email, "s" for SMS. */
function news_key(array $s, string $ch): string { return $s['id'] . $ch . substr(hash_hmac('sha256', "news:{$s['id']}:$ch:" . ($ch === 'e' ? strtolower($s['email']) : msisdn($s['phone'])), (string) config('cron_key')), 0, 14); }
function news_link(array $s, string $ch): string { return base_url() . '/' . page_link('updates', news_key($s, $ch)); }
function find_subscriber(string $key): ?array
{
    if (!preg_match('/^(\d{1,9})([es])[a-f0-9]{14}$/', $key, $m)) return null;
    $s = row('SELECT * FROM {subscribers} WHERE id=?', [$m[1]]);
    return $s && hash_equals(news_key($s, $m[2]), $key) ? $s + ['ch' => $m[2], 'on' => (bool) $s[$m[2] === 'e' ? 'email_on' : 'sms_on']] : null;
}
/** @return array<string,array> who an announcement would reach, one for each address */
function news_people(string $by): array
{
    $out = ['email' => [], 'sms' => []];
    foreach (rows('SELECT * FROM {subscribers} ORDER BY id') as $s) {
        if ($by !== 'sms' && $s['email_on'] && filter_var($s['email'], FILTER_VALIDATE_EMAIL)) $out['email'][strtolower($s['email'])] ??= $s;
        if ($by !== 'email' && $s['sms_on'] && ($p = msisdn($s['phone']))) $out['sms'][$p] ??= $s;
    }
    return $out;
}
/** The SMS version of an announcement, with room for the link that stops them. */
function news_sms(array $n, string $stop): string { return sms_text(mb_strimwidth(trim($n['short']) ?: plain($n['message']), 0, trim($n['short']) !== '' ? 600 : 260, '...')) . "\nStop: $stop"; }
