<?php
/**
 * Every section of the back office, in one place. The database tables, forms,
 * lists, search and CSV export are all built from this file.
 *
 * Field: name => [type, label, extras]
 * extras: req, options, hint, default, ref (table, label column), private (file is not public)
 */
function modules(): array
{
    static $m = null;
    if ($m) return $m;
    $cur = ['currency', 'Currency'];
    $methods = ['Cash', 'M-Pesa', 'Bank', 'Card', 'Other'];

    $debt = fn(string $dir, array $x) => $x + [
        'table' => 'debts', 'scope' => ['direction' => $dir], 'group' => 'Money', 'order' => "status='settled', id DESC",
        'fields' => [
            'person' => ['text', $dir === 'owe' ? 'Who I owe' : 'Who owes me', ['req' => 1]],
            'phone' => ['tel', 'Phone or WhatsApp', ['hint' => 'With country code, e.g. +254 7…']],
            'email' => ['email', 'Email'],
            'principal' => ['money', 'Amount', ['req' => 1]],
            'interest' => ['money', 'Interest or fees', ['hint' => 'Total extra amount, not a percentage']],
            'currency' => $cur,
            'started_on' => ['date', 'Date given', ['default' => 'today']],
            'due_date' => ['date', 'Final due date'],
            'reason' => ['text', 'What it was for'],
            'notes' => ['textarea', 'Notes'],
            'status' => ['select', 'Status', ['options' => ['open' => 'Open', 'settled' => 'Settled']]],
        ] + ($dir === 'owed' ? ['auto_remind' => ['select', 'Remind them automatically', ['options' => ['none' => 'No', 'sms' => 'By SMS', 'email' => 'By email', 'both' => 'By SMS and email'], 'hint' => '3 days before, on the day, then every week while it is late']]] : []),
        'hidden' => $dir === 'owe' ? ['auto_remind' => "VARCHAR(255) NOT NULL DEFAULT 'none'"] : [],
        'list' => ['person', 'reason', 'due_date', 'status'], 'search' => ['person', 'reason', 'notes'], 'filters' => ['status'],
        'children' => ['installments' => 'debt_id', 'payments' => 'debt_id'],
    ];

    return $m = [
        // ---------- Plan ----------
        'events' => ['title' => 'Schedule', 'one' => 'schedule entry', 'group' => 'Plan', 'icon' => 'calendar-clock', 'order' => 'start_at DESC',
            'intro' => 'Meetings, client calls, travel and anything with a time.',
            'fields' => [
                'title' => ['text', 'Title', ['req' => 1]],
                'kind' => ['select', 'Type', ['options' => ['Meeting', 'Client work', 'Call', 'Travel', 'Personal', 'Family', 'Other']]],
                'start_at' => ['datetime', 'Starts', ['req' => 1]],
                'end_at' => ['datetime', 'Ends'],
                'repeats' => ['select', 'Repeats', ['options' => REPEATS]],
                'repeat_until' => ['date', 'Repeat until', ['hint' => 'Leave empty to keep repeating']],
                'location' => ['text', 'Place or meeting link'],
                'remind' => ['select', 'Remind me', ['options' => ['0' => 'No', '10' => '10 minutes before', '30' => '30 minutes before', '60' => '1 hour before', '1440' => '1 day before']]],
                'remind_by' => ['select', 'Send it by', ['options' => ['email' => 'Email', 'sms' => 'SMS', 'both' => 'Email and SMS']]],
                'notes' => ['textarea', 'Notes'],
            ],
            'hidden' => ['notified_at' => 'DATETIME NULL'],
            'list' => ['title', 'kind', 'start_at', 'repeats', 'location'], 'search' => ['title', 'location', 'notes'], 'filters' => ['kind']],

        'reminders' => ['title' => 'Reminders', 'one' => 'reminder', 'group' => 'Plan', 'icon' => 'bell', 'order' => 'done, due_at',
            'intro' => 'Remind yourself, or have a message sent to someone else, by email or SMS.',
            'fields' => [
                'title' => ['text', 'What is it about', ['req' => 1]],
                'audience' => ['select', 'Who to remind', ['options' => ['me' => 'Me', 'other' => 'Someone else']]],
                'due_at' => ['datetime', 'When', ['req' => 1]],
                'repeats' => ['select', 'Repeats', ['options' => REPEATS]],
                'send_by' => ['select', 'Send it by', ['options' => ['email' => 'Email', 'sms' => 'SMS', 'both' => 'Email and SMS', 'none' => 'Only show it in the office']]],
                'to_name' => ['text', 'Their name', ['when' => 'audience=other', 'people' => 1]],
                'to_phone' => ['tel', 'Their phone', ['when' => 'audience=other', 'hint' => 'SMS works for Kenyan mobile numbers']],
                'to_email' => ['email', 'Their email', ['when' => 'audience=other']],
                'message' => ['textarea', 'Message to send them', ['when' => 'audience=other', 'rows' => 4, 'sms' => 1, 'hint' => '{name} becomes their first name. Leave empty to send a short reminder made from the title.']],
                'notes' => ['textarea', 'Private notes', ['rows' => 3]],
                'done' => ['checkbox', 'Done'],
            ],
            'hidden' => ['notified_at' => 'DATETIME NULL'], 'tick' => 'done',
            'list' => ['title', 'due_at', 'repeats', 'audience', 'send_by'], 'search' => ['title', 'to_name', 'notes'], 'filters' => ['done', 'audience']],

        'tasks' => ['title' => 'Daily tasks', 'one' => 'task', 'group' => 'Plan', 'icon' => 'square-check-big',
            'order' => "done, task_date IS NULL, task_date, FIELD(priority,'high','normal','low')",
            'fields' => [
                'title' => ['text', 'Task', ['req' => 1]],
                'task_date' => ['date', 'Day', ['default' => 'today']],
                'priority' => ['select', 'Priority', ['options' => ['normal' => 'Normal', 'high' => 'High', 'low' => 'Low']]],
                'area' => ['select', 'Area', ['options' => ['Work', 'Clients', 'Personal', 'Family', 'Money', 'Learning']]],
                'repeats' => ['select', 'Repeats', ['options' => REPEATS, 'hint' => 'Ticking a repeating task creates the next one']],
                'notes' => ['textarea', 'Notes'],
                'done' => ['checkbox', 'Done'],
            ],
            'hidden' => ['done_at' => 'DATETIME NULL'], 'tick' => 'done',
            'list' => ['title', 'task_date', 'priority', 'area', 'repeats'], 'search' => ['title', 'notes'], 'filters' => ['done', 'area', 'priority']],

        'letters' => ['title' => 'Letters', 'one' => 'letter', 'group' => 'Plan', 'icon' => 'file-text', 'order' => 'letter_date DESC, id DESC',
            'intro' => 'Printed on your own letterhead. Save as PDF from the print window.',
            'fields' => [
                'subject' => ['text', 'Subject', ['req' => 1]],
                'letter_date' => ['date', 'Date', ['default' => 'today']],
                'ref_no' => ['text', 'Reference number'],
                'to_name' => ['text', 'Recipient', ['req' => 1]],
                'to_title' => ['text', 'Their title'],
                'to_org' => ['text', 'Organisation'],
                'to_address' => ['textarea', 'Address', ['rows' => 3]],
                'salutation' => ['text', 'Greeting', ['default' => 'Dear Sir/Madam,']],
                'body' => ['textarea', 'Letter', ['req' => 1, 'rows' => 16, 'hint' => 'Leave an empty line between paragraphs. **bold** and - lists work.']],
                'closing' => ['text', 'Closing', ['default' => 'Yours faithfully,']],
                'status' => ['select', 'Status', ['options' => ['draft' => 'Draft', 'sent' => 'Sent']]],
            ],
            'list' => ['subject', 'to_name', 'to_org', 'letter_date', 'status'], 'search' => ['subject', 'to_name', 'to_org', 'body'], 'filters' => ['status']],

        'bookings' => ['title' => 'Booked calls', 'one' => 'call', 'group' => 'Plan', 'icon' => 'phone', 'order' => "start_at<NOW(), IF(start_at<NOW(),NULL,start_at), start_at DESC", 'detail' => 'lead', 'intro' => 'Calls people booked on your website, and calls you add yourself.',
            'fields' => [
                'name' => ['text', 'Name', ['req' => 1, 'people' => 1]], 'phone' => ['tel', 'Phone'], 'email' => ['email', 'Email'], 'start_at' => ['datetime', 'When', ['req' => 1]], 'minutes' => ['number', 'Minutes', ['default' => 30]], 'how' => ['text', 'How', ['default' => 'WhatsApp call']],
                'topic' => ['textarea', 'What it is about', ['rows' => 3]], 'status' => ['select', 'Status', ['options' => ['confirmed' => 'Booked', 'done' => 'Done', 'cancelled' => 'Cancelled']]], 'notes' => ['textarea', 'My notes', ['rows' => 3]],
            ],
            'hidden' => ['token' => "VARCHAR(40) NOT NULL DEFAULT ''", 'ip' => "VARCHAR(45) NOT NULL DEFAULT ''"], 'list' => ['name', 'start_at', 'how', 'phone', 'status'], 'search' => ['name', 'phone', 'email', 'topic'], 'filters' => ['status']],

        // ---------- Money ----------
        'expenses' => ['title' => 'Spending', 'one' => 'expense', 'group' => 'Money', 'icon' => 'wallet', 'order' => 'spent_on DESC, id DESC',
            'fields' => [
                'spent_on' => ['date', 'Date', ['req' => 1, 'default' => 'today']],
                'amount' => ['money', 'Amount', ['req' => 1]],
                'currency' => $cur,
                'category' => ['select', 'Category', ['options' => expense_categories()]],
                'description' => ['text', 'What for'],
                'method' => ['select', 'Paid with', ['options' => $methods]],
            ],
            'list' => ['spent_on', 'description', 'category', 'method', 'amount'], 'search' => ['description'], 'filters' => ['category', 'method'], 'date' => 'spent_on', 'sum' => 'amount'],

        'limits' => ['title' => 'Spending limits', 'one' => 'limit', 'group' => 'Money', 'icon' => 'gauge', 'order' => "FIELD(period,'daily','weekly','monthly'), category",
            'intro' => 'Set how much you allow yourself per day, week or month. Limits are in your main currency.',
            'fields' => [
                'period' => ['select', 'Every', ['options' => ['daily' => 'Day', 'weekly' => 'Week', 'monthly' => 'Month']]],
                'category' => ['select', 'Applies to', ['options' => ['' => 'All spending'] + array_combine(expense_categories(), expense_categories())]],
                'amount' => ['money', 'Limit', ['req' => 1]],
            ],
            'list' => ['period', 'category', 'amount'], 'search' => [], 'filters' => []],

        'incomes' => ['title' => 'Income', 'one' => 'income', 'group' => 'Money', 'icon' => 'trending-up', 'order' => 'received_on DESC, id DESC',
            'fields' => [
                'received_on' => ['date', 'Date', ['req' => 1, 'default' => 'today']],
                'amount' => ['money', 'Amount', ['req' => 1]],
                'currency' => $cur,
                'source' => ['select', 'Source', ['options' => ['Shanfix Technology', 'Web development', 'Software project', 'Graphic design', 'Salary', 'Investment', 'Debt repaid', 'Other']]],
                'description' => ['text', 'From or description'],
                'method' => ['select', 'Received by', ['options' => $methods]],
            ],
            'list' => ['received_on', 'description', 'source', 'method', 'amount'], 'search' => ['description'], 'filters' => ['source'], 'date' => 'received_on', 'sum' => 'amount'],

        'savings' => ['title' => 'Savings targets', 'one' => 'savings target', 'group' => 'Money', 'icon' => 'piggy-bank', 'order' => "status='reached', target_date IS NULL, target_date",
            'fields' => [
                'name' => ['text', 'Saving for', ['req' => 1]],
                'target' => ['money', 'Target amount', ['req' => 1]],
                'currency' => $cur,
                'target_date' => ['date', 'Target date'],
                'kept_in' => ['text', 'Where the money is kept', ['hint' => 'Bank, SACCO, M-Pesa…']],
                'notes' => ['textarea', 'Notes'],
                'status' => ['select', 'Status', ['options' => ['active' => 'Saving', 'reached' => 'Reached', 'paused' => 'Paused']]],
            ],
            'list' => ['name', 'target', 'target_date', 'kept_in', 'status'], 'search' => ['name', 'notes'], 'filters' => ['status'],
            'children' => ['savings_entries' => 'saving_id']],
        'savings_entries' => ['title' => 'Deposits and withdrawals', 'one' => 'entry', 'parent' => 'savings', 'fk' => 'saving_id', 'order' => 'entry_date DESC, id DESC',
            'fields' => [
                'entry_date' => ['date', 'Date', ['req' => 1, 'default' => 'today']],
                'kind' => ['select', 'Type', ['options' => ['in' => 'Deposit', 'out' => 'Withdrawal']]],
                'amount' => ['money', 'Amount', ['req' => 1]],
                'note' => ['text', 'Note'],
            ], 'list' => ['entry_date', 'kind', 'amount', 'note']],

        'debts_owe' => $debt('owe', ['title' => 'Debts I owe', 'one' => 'debt', 'icon' => 'receipt', 'intro' => 'What you owe, and the plan for paying it back.']),
        'debts_owed' => $debt('owed', ['title' => 'Owed to me', 'one' => 'person who owes me', 'icon' => 'hand-coins', 'intro' => 'Who owes you, their payment plan, and a ready WhatsApp reminder.']),
        'installments' => ['title' => 'Payment plan', 'one' => 'instalment', 'parent' => 'debts', 'fk' => 'debt_id', 'order' => 'due_date, id',
            'fields' => ['due_date' => ['date', 'Due', ['req' => 1]], 'amount' => ['money', 'Amount', ['req' => 1]]], 'list' => ['due_date', 'amount']],
        'payments' => ['title' => 'Payments made', 'one' => 'payment', 'parent' => 'debts', 'fk' => 'debt_id', 'order' => 'paid_on DESC, id DESC',
            'fields' => [
                'paid_on' => ['date', 'Date', ['req' => 1, 'default' => 'today']],
                'amount' => ['money', 'Amount', ['req' => 1]],
                'method' => ['select', 'Method', ['options' => $methods]],
                'note' => ['text', 'Note'],
            ], 'list' => ['paid_on', 'amount', 'method', 'note']],

        // ---------- Life ----------
        'goals' => ['title' => 'Long-term goals', 'one' => 'goal', 'group' => 'Life', 'icon' => 'target', 'order' => "status='achieved', target_date IS NULL, target_date",
            'fields' => [
                'title' => ['text', 'Goal', ['req' => 1]],
                'area' => ['select', 'Area', ['options' => ['Business', 'Career', 'Money', 'Family', 'Health', 'Learning', 'Faith', 'Other']]],
                'target_date' => ['date', 'Achieve by'],
                'why' => ['textarea', 'Why it matters', ['rows' => 3]],
                'how' => ['textarea', 'How I will achieve it', ['hint' => 'Your overall approach. Add the individual steps after saving.']],
                'status' => ['select', 'Status', ['options' => ['active' => 'In progress', 'achieved' => 'Achieved', 'paused' => 'Paused']]],
            ],
            'list' => ['title', 'area', 'target_date', 'status'], 'search' => ['title', 'why', 'how'], 'filters' => ['status', 'area'],
            'children' => ['goal_steps' => 'goal_id']],
        'goal_steps' => ['title' => 'Steps', 'one' => 'step', 'parent' => 'goals', 'fk' => 'goal_id', 'order' => 'done, due_date IS NULL, due_date, id', 'tick' => 'done',
            'fields' => ['title' => ['text', 'Step', ['req' => 1]], 'due_date' => ['date', 'By'], 'done' => ['checkbox', 'Done']], 'list' => ['title', 'due_date']],

        'assets' => ['title' => 'Assets', 'one' => 'asset', 'group' => 'Life', 'icon' => 'landmark', 'order' => 'name',
            'fields' => [
                'name' => ['text', 'Asset', ['req' => 1]],
                'category' => ['select', 'Type', ['options' => ['Land', 'House', 'Vehicle', 'Business', 'Bank or SACCO', 'Shares', 'Insurance', 'Equipment', 'Domain or website', 'Other']]],
                'value' => ['money', 'Current value'],
                'currency' => $cur,
                'acquired_on' => ['date', 'Acquired'],
                'location' => ['text', 'Location'],
                'reference' => ['text', 'Title, plate or account number'],
                'document' => ['pdf', 'Document', ['private' => 1, 'hint' => 'PDF or photo. Only visible here after sign-in.']],
                'notes' => ['textarea', 'Notes'],
            ],
            'list' => ['name', 'category', 'location', 'value'], 'search' => ['name', 'location', 'reference', 'notes'], 'filters' => ['category'],
            'children' => ['shares' => 'asset_id']],
        'shares' => ['title' => 'Beneficiaries', 'one' => 'beneficiary share', 'parent' => 'assets', 'fk' => 'asset_id', 'order' => 'percent DESC',
            'fields' => ['beneficiary_id' => ['ref', 'Beneficiary', ['req' => 1, 'ref' => ['beneficiaries', 'name']]], 'percent' => ['number', 'Share %', ['req' => 1]]],
            'list' => ['beneficiary_id', 'percent']],
        'beneficiaries' => ['title' => 'Beneficiaries', 'one' => 'beneficiary', 'group' => 'Life', 'icon' => 'users', 'order' => 'name',
            'intro' => 'Add people here, then open an asset to give each one a share.',
            'fields' => [
                'name' => ['text', 'Full name', ['req' => 1]], 'relationship' => ['text', 'Relationship'], 'phone' => ['tel', 'Phone'],
                'id_number' => ['text', 'ID or passport number'], 'notes' => ['textarea', 'Notes'],
            ],
            'list' => ['name', 'relationship', 'phone'], 'search' => ['name', 'relationship'], 'filters' => []],

        'family' => ['title' => 'Family', 'one' => 'family member', 'group' => 'Life', 'icon' => 'heart', 'order' => 'name',
            'intro' => 'Birthdays appear in your calendar automatically.',
            'fields' => [
                'name' => ['text', 'Full name', ['req' => 1]],
                'relationship' => ['select', 'Relationship', ['options' => ['Spouse', 'Child', 'Father', 'Mother', 'Brother', 'Sister', 'Grandparent', 'In-law', 'Other']]],
                'birthday' => ['date', 'Birthday'], 'phone' => ['tel', 'Phone'], 'email' => ['email', 'Email'], 'location' => ['text', 'Lives in'],
                'photo' => ['image', 'Photo', ['private' => 1]], 'notes' => ['textarea', 'Notes'],
            ],
            'list' => ['photo', 'name', 'relationship', 'birthday', 'phone'], 'search' => ['name', 'notes'], 'filters' => ['relationship']],
        'gallery' => ['title' => 'Family gallery', 'one' => 'photo', 'group' => 'Life', 'icon' => 'images', 'order' => 'taken_on DESC, id DESC', 'view' => 'gallery',
            'fields' => ['photo' => ['image', 'Photo', ['private' => 1, 'req' => 1]], 'caption' => ['text', 'Caption'], 'album' => ['text', 'Album'], 'taken_on' => ['date', 'Date taken']],
            'list' => ['photo', 'caption', 'album', 'taken_on'], 'search' => ['caption', 'album'], 'filters' => []],

        // ---------- Notifications ----------
        'news' => ['title' => 'Announcements', 'one' => 'announcement', 'group' => 'Notifications', 'icon' => 'megaphone', 'order' => 'id DESC', 'detail' => 'announce', 'intro' => 'News and offers for the people who asked for your updates.',
            'fields' => [
                'title' => ['text', 'Title', ['req' => 1, 'hint' => 'The subject of the email']],
                'send_by' => ['select', 'Send it by', ['options' => ['email' => 'Email', 'sms' => 'SMS', 'both' => 'Email and SMS']]],
                'message' => ['textarea', 'Message', ['req' => 1, 'rows' => 8, 'hint' => '{name} becomes their first name. ## for headings, **bold**, - lists']],
                'short' => ['textarea', 'SMS version', ['when' => 'send_by=sms,both', 'rows' => 3, 'sms' => 1, 'hint' => 'Leave empty to use the start of the message. A link to stop is added by itself.']],
                'button' => ['text', 'Button', ['when' => 'send_by=email,both', 'hint' => 'e.g. See the offer']], 'link' => ['url', 'Where the button goes', ['when' => 'send_by=email,both']],
            ],
            'hidden' => ['sent_at' => 'DATETIME NULL', 'people' => 'INT NOT NULL DEFAULT 0'], 'list' => ['title', 'send_by'], 'search' => ['title', 'message'], 'filters' => []],
        'subscribers' => ['title' => 'Subscribers', 'one' => 'subscriber', 'group' => 'Notifications', 'icon' => 'users', 'order' => 'id DESC', 'intro' => 'People who asked for your updates. Only add someone who has agreed.',
            'fields' => [
                'name' => ['text', 'Name'], 'email' => ['email', 'Email'], 'phone' => ['tel', 'Phone', ['hint' => 'SMS works for Kenyan mobile numbers']],
                'email_on' => ['checkbox', 'Send by email', ['default' => 1]], 'sms_on' => ['checkbox', 'Send by SMS', ['default' => 1]], 'notes' => ['text', 'Notes'],
            ],
            'hidden' => ['ip' => "VARCHAR(45) NOT NULL DEFAULT ''"], 'list' => ['name', 'email', 'phone', 'email_on', 'sms_on'], 'search' => ['name', 'email', 'phone'], 'filters' => ['email_on', 'sms_on']],

        // ---------- Website ----------
        'docs' => ['title' => 'Shared documents', 'one' => 'share', 'group' => 'Website', 'icon' => 'folder-open', 'order' => 'id DESC', 'view' => 'docs', 'detail' => 'doc',
            'fields' => [
                'title' => ['text', 'Title', ['req' => 1]], 'recipient' => ['text', 'Prepared for', ['hint' => 'Optional. A person or company, shown on the page']],
                'message' => ['textarea', 'Message or information', ['rows' => 5, 'hint' => 'Shown beside the files. ## for headings, **bold**, - lists, [text](https://link)']],
                'expires_on' => ['date', 'Last day the link works', ['hint' => 'Leave empty for no end date']], 'password' => ['text', 'Password', ['hint' => 'Leave empty and anyone with the link can open it']],
                'download' => ['checkbox', 'Let people download the files', ['default' => 1]], 'live' => ['checkbox', 'Link is on', ['default' => 1]],
            ],
            'hidden' => ['token' => "VARCHAR(40) NOT NULL DEFAULT ''", 'views' => 'INT NOT NULL DEFAULT 0', 'opened_at' => 'DATETIME NULL'],
            'list' => ['title', 'recipient', 'expires_on', 'live'], 'search' => ['title', 'recipient', 'message'], 'filters' => []],
        'links' => ['title' => 'Links page', 'one' => 'link', 'group' => 'Website', 'icon' => 'link', 'order' => 'sort, id', 'public' => 1, 'view' => 'links',
            'fields' => [
                'kind' => ['select', 'What are you adding?', ['options' => ['link' => 'A link', 'page' => 'A page on my website', 'heading' => 'A heading']]],
                'title' => ['text', 'Text on the button', ['req' => 1]],
                'url' => ['link', 'Goes to', ['when' => 'kind=link', 'hint' => 'A web address, an email or a phone number']],
                'page' => ['select', 'Which page', ['when' => 'kind=page', 'options' => array_map(fn($x) => $x[0], LINK_PAGES)]],
                'note' => ['text', 'Small text under it', ['when' => 'kind=link,page']],
                'icon' => ['select', 'Icon', ['when' => 'kind=link,page', 'options' => ['auto' => 'Choose for me', 'globe' => 'Globe', 'whatsapp' => 'WhatsApp', 'shopping-bag' => 'Shop', 'briefcase' => 'Portfolio', 'video' => 'Video', 'music' => 'Music', 'file-text' => 'Document', 'calendar-days' => 'Booking', 'map-pin' => 'Location', 'gift' => 'Offer', 'users' => 'Group']]],
                'image' => ['image', 'Small picture instead of the icon', ['when' => 'kind=link,page', 'hint' => 'Square works best']],
                'featured' => ['checkbox', 'Make it stand out', ['when' => 'kind=link,page']], 'live' => ['checkbox', 'Show on the page', ['default' => 1]],
            ],
            'hidden' => ['sort' => 'INT NOT NULL DEFAULT 0', 'clicks' => 'INT NOT NULL DEFAULT 0'],
            'list' => ['title', 'kind', 'url', 'live'], 'search' => ['title', 'url'], 'filters' => []],
        'cards' => ['title' => 'Digital cards', 'one' => 'digital card', 'group' => 'Website', 'icon' => 'id-card', 'order' => 'sort, id', 'public' => 1, 'view' => 'bizcards',
            'fields' => [
                'design' => ['select', 'Design', ['options' => ['studio' => 'Studio', 'split' => 'Split', 'clean' => 'Clean', 'wave' => 'Wave', 'executive' => 'Executive']]],
                'color1' => ['color', 'Main colour', ['default' => '#ff014f']], 'color2' => ['color', 'Second colour', ['default' => '#1b1d21']],
                'name' => ['text', 'Full name', ['req' => 1]], 'job' => ['text', 'Job title'], 'company' => ['text', 'Company'], 'tagline' => ['text', 'Tagline', ['hint' => 'Shown on the back']],
                'phone' => ['tel', 'Phone', ['hint' => 'With country code, e.g. +254 7…']], 'phone2' => ['tel', 'Second phone'], 'whatsapp' => ['tel', 'WhatsApp number', ['hint' => 'For the WhatsApp button on the online card']],
                'email' => ['email', 'Email', ['hint' => 'Everyone who opens the card can see it']], 'website' => ['url', 'Website'], 'address' => ['text', 'Location'],
                'services' => ['textarea', 'Services on the back', ['rows' => 4, 'hint' => 'One per line, up to 4']],
                'logo' => ['image', 'Logo', ['hint' => 'A PNG with a transparent background works best. Without one, the first letter of the company is used.']],
                'plate' => ['checkbox', 'Put a white box behind the logo'],
                'photo' => ['image', 'Photo', ['hint' => 'Optional. The Executive design does not show it on the card.']],
                'live' => ['checkbox', 'Show on my cards page', ['default' => 1]],
            ],
            'hidden' => ['slug' => "VARCHAR(100) NOT NULL DEFAULT ''", 'sort' => 'INT NOT NULL DEFAULT 0', 'saves' => 'INT NOT NULL DEFAULT 0', 'shot' => "VARCHAR(40) NOT NULL DEFAULT ''"],
            'list' => ['name', 'job', 'company', 'phone', 'live'], 'search' => ['name', 'company', 'job'], 'filters' => []],
        'services' => ['title' => 'Services', 'one' => 'service', 'group' => 'Marketplace', 'icon' => 'layers', 'order' => 'sort, id', 'public' => 1,
            'fields' => [
                'title' => ['text', 'Service', ['req' => 1]], 'category' => ['text', 'Category', ['suggest' => 'services', 'hint' => 'Services are grouped by this']],
                'price' => ['money', 'Price', ['hint' => 'Leave empty to show “Ask for a price”']], 'currency' => $cur, 'price_from' => ['checkbox', 'Show it as “From” this price'], 'price_note' => ['text', 'After the price', ['hint' => 'e.g. per piece, per month']],
                'icon' => ['select', 'Icon', ['options' => ['code' => 'Code', 'monitor' => 'Website', 'server' => 'Software', 'pen-tool' => 'Design', 'palette' => 'Branding', 'smartphone' => 'Mobile', 'megaphone' => 'Marketing', 'package' => 'Package']]],
                'summary' => ['textarea', 'Short description', ['rows' => 3, 'hint' => 'Shown on the home page and in the catalogue']], 'image' => ['image', 'Main picture', ['hint' => 'Looks best at 4:3']], 'gallery' => ['images', 'More pictures'], 'featured' => ['checkbox', 'Show in the moving banner'], 'body' => ['textarea', 'Its own page', ['rows' => 12, 'hint' => 'What is included, how you work. ## for headings, **bold**, - lists']],
                'slug' => ['slug', 'Web address', ['hint' => 'Made from the title if left empty']], 'seo_title' => ['text', 'Title in Google', ['hint' => 'Leave empty and one is made for you', 'count' => 60]], 'seo_desc' => ['textarea', 'Description in Google', ['rows' => 2, 'hint' => 'Leave empty to use the summary', 'count' => 160]], 'sort' => ['number', 'Order'], 'live' => ['checkbox', 'Show on website', ['default' => 1]],
            ],
            'hidden' => ['updated_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'],
            'list' => ['title', 'category', 'price', 'live'], 'search' => ['title', 'category'], 'filters' => []],
        'products' => ['title' => 'Products', 'one' => 'product', 'group' => 'Marketplace', 'icon' => 'shopping-bag', 'order' => 'sort, id DESC', 'public' => 1,
            'fields' => [
                'title' => ['text', 'Product', ['req' => 1]], 'category' => ['text', 'Category', ['suggest' => 'products', 'hint' => 'Products are grouped by this']],
                'price' => ['money', 'Price', ['hint' => 'Leave empty to show “Ask for a price”']], 'currency' => $cur, 'price_from' => ['checkbox', 'Show it as “From” this price'], 'price_note' => ['text', 'After the price', ['hint' => 'e.g. per piece, per month']],
                'summary' => ['textarea', 'Short description', ['rows' => 3]], 'image' => ['image', 'Main picture', ['hint' => 'Looks best at 4:3']], 'gallery' => ['images', 'More pictures'],
                'body' => ['textarea', 'Full description', ['rows' => 9, 'hint' => 'Sizes, materials, what is included. ## for headings, **bold**, - lists']],
                'stock' => ['select', 'Availability', ['options' => ['In stock', 'Made to order', 'Out of stock']]], 'featured' => ['checkbox', 'Show in the moving banner'],
                'slug' => ['slug', 'Web address', ['hint' => 'Made from the title if left empty']], 'seo_title' => ['text', 'Title in Google', ['hint' => 'Leave empty and one is made for you', 'count' => 60]], 'seo_desc' => ['textarea', 'Description in Google', ['rows' => 2, 'hint' => 'Leave empty to use the summary', 'count' => 160]],
                'sort' => ['number', 'Order'], 'live' => ['checkbox', 'Show on website', ['default' => 1]],
            ],
            'hidden' => ['updated_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'],
            'list' => ['image', 'title', 'category', 'price', 'live'], 'search' => ['title', 'category'], 'filters' => ['stock']],
        'quotes' => ['title' => 'Quote requests', 'one' => 'quote request', 'group' => 'Marketplace', 'icon' => 'receipt', 'order' => "status='new' DESC, id DESC", 'detail' => 'lead',
            'fields' => [
                'item' => ['text', 'What they need', ['req' => 1]], 'name' => ['text', 'Name', ['req' => 1]], 'phone' => ['tel', 'Phone'], 'email' => ['email', 'Email'],
                'kind' => ['select', 'Type', ['options' => ['product' => 'Product', 'service' => 'Service', 'other' => 'Something else']]], 'quantity' => ['number', 'Pieces'], 'budget' => ['money', 'Their budget'], 'currency' => $cur, 'offer' => ['money', 'My price', ['hint' => 'Sent to them when you mark it as Quoted']],
                'needed_by' => ['date', 'Needed by'], 'message' => ['textarea', 'Their message', ['rows' => 4]], 'status' => ['select', 'Status', ['options' => ['new' => 'New', 'quoted' => 'Quoted', 'won' => 'Won', 'closed' => 'Closed']]], 'notes' => ['textarea', 'My notes', ['rows' => 3]],
            ],
            'hidden' => ['ip' => "VARCHAR(45) NOT NULL DEFAULT ''"], 'list' => ['item', 'name', 'quantity', 'budget', 'phone', 'status'], 'search' => ['item', 'name', 'phone'], 'filters' => ['status']],
        'proposals' => ['title' => 'Project proposals', 'one' => 'proposal', 'group' => 'Marketplace', 'icon' => 'handshake', 'order' => "status='new' DESC, id DESC", 'detail' => 'lead',
            'fields' => [
                'title' => ['text', 'Project', ['req' => 1]], 'name' => ['text', 'From', ['req' => 1]], 'company' => ['text', 'Company'], 'phone' => ['tel', 'Phone'], 'email' => ['email', 'Email'],
                'type' => ['select', 'Type of project', ['options' => PROPOSAL_TYPES]],
                'start_on' => ['date', 'Proposed start'], 'duration' => ['text', 'How long it will take'], 'budget' => ['money', 'Budget'], 'currency' => $cur,
                'goal' => ['textarea', 'What it is meant to achieve', ['rows' => 4]], 'benefits' => ['textarea', 'Benefits', ['rows' => 4]], 'details' => ['textarea', 'More details', ['rows' => 4]],
                'status' => ['select', 'Status', ['options' => ['new' => 'New', 'talking' => 'Talking', 'accepted' => 'Accepted', 'declined' => 'Declined']]], 'notes' => ['textarea', 'My notes', ['rows' => 3]],
            ],
            'hidden' => ['ip' => "VARCHAR(45) NOT NULL DEFAULT ''"], 'list' => ['title', 'name', 'type', 'start_on', 'status'], 'search' => ['title', 'name', 'company'], 'filters' => ['status', 'type']],
        'gifts' => ['title' => 'Sodas', 'one' => 'soda', 'group' => 'Marketplace', 'icon' => 'cup-soda', 'order' => 'id DESC', 'detail' => 'lead', 'intro' => 'Money people sent to appreciate you.',
            'fields' => [
                'name' => ['text', 'From'], 'amount' => ['money', 'Amount', ['req' => 1]], 'currency' => $cur, 'method' => ['select', 'Paid by', ['options' => ['mpesa' => 'M-Pesa', 'bank' => 'Bank transfer']]],
                'status' => ['select', 'Status', ['options' => ['paid' => 'Paid', 'sent' => 'Check your bank', 'pending' => 'Waiting for PIN', 'failed' => 'Not paid']]],
                'phone' => ['tel', 'Phone'], 'reference' => ['text', 'Receipt or reference'], 'message' => ['textarea', 'Message', ['rows' => 3]],
            ],
            'hidden' => ['token' => "VARCHAR(40) NOT NULL DEFAULT ''", 'checkout_id' => "VARCHAR(80) NOT NULL DEFAULT ''", 'problem' => "VARCHAR(255) NOT NULL DEFAULT ''", 'ip' => "VARCHAR(45) NOT NULL DEFAULT ''", 'asked_at' => 'DATETIME NULL'],
            'list' => ['name', 'amount', 'method', 'status', 'reference'], 'search' => ['name', 'reference', 'phone'], 'filters' => ['status']],
        'projects' => ['title' => 'Projects', 'one' => 'project', 'group' => 'Website', 'icon' => 'briefcase', 'order' => 'sort, id DESC', 'public' => 1,
            'fields' => [
                'title' => ['text', 'Project', ['req' => 1]], 'category' => ['select', 'Category', ['options' => ['Web Development', 'Software', 'Graphic Design', 'Branding']]],
                'client' => ['text', 'Client'], 'year' => ['text', 'Year'], 'image' => ['image', 'Header image', ['hint' => 'Shown across the top of the project page. A wide picture looks best.']], 'gallery' => ['images', 'More pictures'],
                'summary' => ['text', 'One-line summary'], 'body' => ['textarea', 'Project brief', ['rows' => 8, 'hint' => 'What the client needed and what you did. ## for headings, **bold**, - lists']], 'tools' => ['text', 'Tools used', ['hint' => 'Separate with commas']],
                'challenge' => ['textarea', 'The problem', ['rows' => 4, 'hint' => 'What was not working for the client before']], 'solution' => ['textarea', 'What I did', ['rows' => 5]], 'results' => ['textarea', 'Results', ['rows' => 3, 'hint' => 'One per line: number | what it means, e.g. 40% | more orders']],
                'quote' => ['textarea', 'What the client said', ['rows' => 3]], 'quote_by' => ['text', 'Who said it', ['hint' => 'Name and role']],
                'link' => ['url', 'Project website', ['hint' => 'Opens in a new tab']], 'slug' => ['slug', 'Web address', ['hint' => 'Made from the title if left empty']], 'seo_title' => ['text', 'Title in Google', ['hint' => 'Leave empty and one is made for you', 'count' => 60]], 'seo_desc' => ['textarea', 'Description in Google', ['rows' => 2, 'hint' => 'Leave empty to use the summary', 'count' => 160]], 'sort' => ['number', 'Order'], 'live' => ['checkbox', 'Show on website', ['default' => 1]],
            ],
            'hidden' => ['updated_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'],
            'list' => ['image', 'title', 'category', 'client', 'live'], 'search' => ['title', 'client'], 'filters' => ['category']],
        'experience' => ['title' => 'Resume', 'one' => 'resume entry', 'group' => 'Website', 'icon' => 'graduation-cap', 'order' => 'sort, id', 'public' => 1,
            'fields' => [
                'kind' => ['select', 'Type', ['options' => ['job' => 'Work experience', 'edu' => 'Education and training']]],
                'title' => ['text', 'Role or course', ['req' => 1]], 'place' => ['text', 'Company or school'], 'period' => ['text', 'Period', ['hint' => 'e.g. 2019 – Present']],
                'summary' => ['textarea', 'Description', ['rows' => 4]], 'sort' => ['number', 'Order'], 'live' => ['checkbox', 'Show on website', ['default' => 1]],
            ],
            'list' => ['title', 'place', 'period', 'kind', 'live'], 'search' => ['title', 'place'], 'filters' => ['kind']],
        'skills' => ['title' => 'Skills', 'one' => 'skill', 'group' => 'Website', 'icon' => 'award', 'order' => 'kind, sort, id', 'public' => 1,
            'fields' => [
                'name' => ['text', 'Skill', ['req' => 1]], 'kind' => ['select', 'Group', ['options' => ['dev' => 'Development', 'design' => 'Design']]],
                'level' => ['number', 'Level (0–100)', ['default' => 80, 'range' => 1]], 'sort' => ['number', 'Order'],
            ],
            'list' => ['name', 'kind', 'level'], 'search' => ['name'], 'filters' => ['kind']],
        'clients' => ['title' => 'Clients', 'one' => 'client', 'group' => 'Website', 'icon' => 'building-2', 'order' => 'sort, id', 'public' => 1,
            'fields' => ['name' => ['text', 'Client', ['req' => 1]], 'logo' => ['image', 'Logo'], 'link' => ['url', 'Website'], 'sort' => ['number', 'Order'], 'live' => ['checkbox', 'Show on website', ['default' => 1]]],
            'list' => ['logo', 'name', 'live'], 'search' => ['name'], 'filters' => []],
        'testimonials' => ['title' => 'Testimonials', 'one' => 'testimonial', 'group' => 'Website', 'icon' => 'quote', 'order' => 'sort, id', 'public' => 1,
            'fields' => ['name' => ['text', 'Client name', ['req' => 1]], 'role' => ['text', 'Role or company'], 'quote' => ['textarea', 'What they said', ['req' => 1]], 'photo' => ['image', 'Photo'], 'sort' => ['number', 'Order'], 'live' => ['checkbox', 'Show on website', ['default' => 1]]],
            'list' => ['name', 'role', 'quote', 'live'], 'search' => ['name', 'quote'], 'filters' => []],
        'posts' => ['title' => 'Blog', 'one' => 'post', 'group' => 'Website', 'icon' => 'pencil', 'order' => 'published_on DESC, id DESC', 'public' => 1,
            'fields' => [
                'title' => ['text', 'Title', ['req' => 1]], 'slug' => ['slug', 'Web address', ['hint' => 'Made from the title if left empty']], 'published_on' => ['date', 'Date', ['default' => 'today', 'hint' => 'Choose a later day and it appears by itself on that day']], 'topic' => ['text', 'Topic', ['suggest' => 'posts', 'hint' => 'Articles on the same topic are linked to each other']],
                'image' => ['image', 'Cover image'], 'excerpt' => ['textarea', 'Summary', ['rows' => 2]],
                'body' => ['textarea', 'Article', ['rows' => 18, 'hint' => '## for headings, **bold**, - lists, [text](https://link)']], 'seo_title' => ['text', 'Title in Google', ['hint' => 'Leave empty and one is made for you', 'count' => 60]], 'seo_desc' => ['textarea', 'Description in Google', ['rows' => 2, 'hint' => 'Leave empty to use the summary', 'count' => 160]], 'live' => ['checkbox', 'Published'],
            ],
            'hidden' => ['updated_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'],
            'list' => ['image', 'title', 'published_on', 'live'], 'search' => ['title', 'body'], 'filters' => ['live']],
    ];
}

function expense_categories(): array
{
    return ['Food', 'Transport', 'Rent', 'Bills and airtime', 'Internet and hosting', 'Family', 'Health', 'Education', 'Business', 'Giving', 'Fun', 'Debt payment', 'Other'];
}

function module(string $key): ?array
{
    $m = modules()[$key] ?? null;
    return $m ? $m + ['key' => $key, 'table' => $key, 'scope' => [], 'list' => [], 'search' => [], 'filters' => [], 'children' => [], 'hidden' => []] : null;
}

/** Options as value => label. Plain lists use the label as the value. */
function options(array $field): array
{
    $o = $field[2]['options'] ?? [];
    return array_is_list($o) && $o !== [] ? array_combine($o, $o) : $o;
}

/** Fields on the "Website content" page, grouped. Same field types as modules. */
function site_fields(): array
{
    return [
        'You' => [
            'name' => ['text', 'Name'], 'roles' => ['textarea', 'Job titles', ['rows' => 4, 'hint' => 'One per line']],
            'company' => ['text', 'Company'], 'photo' => ['image', 'Profile photo', ['hint' => 'Square photo, shown in the profile card']],
            'banner' => ['image', 'Banner image', ['hint' => 'Optional. Replaces the night city at the top. Wide image, about 2400 by 700.']],
        ],
        'Contact details' => [
            'phone1' => ['tel', 'WhatsApp 1'], 'phone1_label' => ['text', 'Label 1'], 'phone2' => ['tel', 'WhatsApp 2'], 'phone2_label' => ['text', 'Label 2'],
            'email' => ['email', 'Public email', ['hint' => 'Hidden on the website while empty']], 'location' => ['text', 'Location'],
        ],
        'About section' => [
            'about_kicker' => ['text', 'Small heading'], 'about_title' => ['text', 'Heading'], 'about_text' => ['textarea', 'Text', ['rows' => 7]],
            'about_points' => ['textarea', 'Tick list', ['rows' => 4, 'hint' => 'One per line']], 'about_image' => ['image', 'Portrait', ['hint' => 'Tall photo, about 3:4']],
            'stats' => ['textarea', 'Key facts', ['rows' => 3, 'hint' => 'One per line: number | label']],
            'cv' => ['pdf', 'CV to download', ['hint' => 'PDF. The button is hidden while empty.']],
        ],
        'Social links' => array_combine(
            ['facebook', 'instagram', 'linkedin', 'github', 'x', 'youtube', 'tiktok', 'behance', 'dribbble'],
            array_map(fn($n) => ['url', $n], ['Facebook', 'Instagram', 'LinkedIn', 'GitHub', 'X', 'YouTube', 'TikTok', 'Behance', 'Dribbble'])),
        'Other text' => [
            'work_title' => ['text', 'Work heading'], 'work_intro' => ['textarea', 'Work introduction', ['rows' => 2]],
            'contact_title' => ['text', 'Contact heading'], 'contact_text' => ['textarea', 'Contact text', ['rows' => 3]], 'footer' => ['text', 'Footer line'],
        ],
        'Look' => [
            'accent' => ['color', 'Accent colour'], 'theme' => ['select', 'Starting theme', ['options' => ['dark' => 'Dark', 'light' => 'Light']]],
            'show_blog' => ['checkbox', 'Show the Blog tab'],
        ],
        'Search engines' => [
            'seo_title' => ['text', 'Home page title in Google', ['hint' => 'Your name and what you do', 'count' => 60]], 'seo_desc' => ['textarea', 'Home page description in Google', ['rows' => 3, 'hint' => 'What you do, where, and why to choose you', 'count' => 160]],
            'og_image' => ['image', 'Picture for shared links', ['hint' => 'Optional. Shown on WhatsApp, Facebook and others, best at 1200 by 630. Left empty, one is made from your name and phone numbers.']],
            'site_url' => ['url', 'Website address', ['hint' => 'https://yourdomain.com']],
            'google_verify' => ['text', 'Google Search Console code', ['hint' => 'Choose “HTML tag” there and paste it here']], 'bing_verify' => ['text', 'Bing Webmaster code', ['hint' => 'Optional. Paste the tag or the code']],
        ],
    ];
}
