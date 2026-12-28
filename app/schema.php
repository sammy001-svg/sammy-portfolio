<?php
/** @return array<string,array> table => its column definitions */
function table_defs(): array
{
    $sql = ['settings' => 'k VARCHAR(60) PRIMARY KEY, v MEDIUMTEXT NOT NULL',
        'users' => ['id INT AUTO_INCREMENT PRIMARY KEY', 'username VARCHAR(60) NOT NULL UNIQUE', 'password_hash VARCHAR(255) NOT NULL', 'last_login DATETIME NULL',
            "`name` VARCHAR(120) NOT NULL DEFAULT ''", '`owner` TINYINT NOT NULL DEFAULT 0', "`areas` VARCHAR(120) NOT NULL DEFAULT ''", '`can_delete` TINYINT NOT NULL DEFAULT 0', '`active` TINYINT NOT NULL DEFAULT 1'],
        // visitor numbers: "seen" holds scrambled codes that are thrown away after a day, "hits" and "wins" only hold totals
        'seen' => "day DATE NOT NULL, h CHAR(20) NOT NULL, src VARCHAR(40) NOT NULL DEFAULT '', path VARCHAR(120) NOT NULL DEFAULT '', chat TINYINT NOT NULL DEFAULT 0, PRIMARY KEY (day, h)",
        'hits' => "day DATE NOT NULL, path VARCHAR(120) NOT NULL, src VARCHAR(40) NOT NULL DEFAULT '', dev VARCHAR(10) NOT NULL DEFAULT '', lang CHAR(2) NOT NULL DEFAULT 'en', title VARCHAR(160) NOT NULL DEFAULT '', n INT NOT NULL DEFAULT 0, people INT NOT NULL DEFAULT 0, PRIMARY KEY (day, path, src, dev, lang)",
        'wins' => "id INT AUTO_INCREMENT PRIMARY KEY, day DATE NOT NULL, kind VARCHAR(20) NOT NULL, src VARCHAR(40) NOT NULL DEFAULT '', path VARCHAR(120) NOT NULL DEFAULT '', KEY (day)",
        'translations' => 'lang CHAR(2) NOT NULL, hash CHAR(32) NOT NULL, src MEDIUMTEXT NOT NULL, txt MEDIUMTEXT NOT NULL, PRIMARY KEY (lang, hash)',
        'login_attempts' => 'id INT AUTO_INCREMENT PRIMARY KEY, ip VARCHAR(45) NOT NULL, at DATETIME NOT NULL, KEY (ip, at)',
        'currencies' => 'code CHAR(3) PRIMARY KEY, rate DECIMAL(16,6) NOT NULL DEFAULT 1',
        'messages' => "id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, phone VARCHAR(60) NOT NULL DEFAULT '', email VARCHAR(190) NOT NULL DEFAULT '', subject VARCHAR(190) NOT NULL DEFAULT '', body TEXT NOT NULL, ip VARCHAR(45) NOT NULL DEFAULT '', is_read TINYINT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, KEY (ip, created_at)",
        'outbox' => "id INT AUTO_INCREMENT PRIMARY KEY, channel VARCHAR(10) NOT NULL, to_addr VARCHAR(190) NOT NULL, to_name VARCHAR(255) NOT NULL DEFAULT '', subject VARCHAR(255) NOT NULL DEFAULT '', body MEDIUMTEXT NOT NULL, extra MEDIUMTEXT NULL, origin VARCHAR(120) NULL UNIQUE, status VARCHAR(10) NOT NULL, attempts TINYINT NOT NULL DEFAULT 0, error VARCHAR(255) NOT NULL DEFAULT '', units DECIMAL(8,2) NOT NULL DEFAULT 0, gateway_id VARCHAR(60) NOT NULL DEFAULT '', next_at DATETIME NULL, sent_at DATETIME NULL, created_at DATETIME NOT NULL, KEY (status, next_at)",
    ];
    $sql = array_map(fn($d) => (array) $d, $sql);
    foreach (array_keys(modules()) as $key) {
        $m = module($key);
        if (isset($sql[$m['table']])) continue;
        $c = ['id INT AUTO_INCREMENT PRIMARY KEY'];
        foreach ($m['scope'] as $col => $_) $c[] = "`$col` VARCHAR(20) NOT NULL, KEY (`$col`)";
        if (isset($m['fk'])) $c[] = "`{$m['fk']}` INT NOT NULL, KEY (`{$m['fk']}`), FOREIGN KEY (`{$m['fk']}`) REFERENCES `" . PRE . "{$m['parent']}` (id) ON DELETE CASCADE";
        foreach ($m['fields'] as $f => [$type]) {
            $c[] = "`$f` " . match ($type) {
                'textarea', 'images' => 'MEDIUMTEXT NOT NULL', 'money' => 'DECIMAL(14,2) NOT NULL DEFAULT 0', 'number' => 'DECIMAL(9,2) NOT NULL DEFAULT 0',
                'date' => 'DATE NULL', 'datetime' => 'DATETIME NULL', 'checkbox' => 'TINYINT NOT NULL DEFAULT 0', 'currency' => "CHAR(3) NOT NULL DEFAULT 'KES'",
                'ref' => 'INT NOT NULL, FOREIGN KEY (`' . $f . '`) REFERENCES `' . PRE . $m['fields'][$f][2]['ref'][0] . '` (id) ON DELETE CASCADE',
                'image', 'pdf' => "VARCHAR(40) NOT NULL DEFAULT ''",
                'select' => "VARCHAR(255) NOT NULL DEFAULT '" . addslashes((string) array_key_first(options($m['fields'][$f]))) . "'", default => "VARCHAR(255) NOT NULL DEFAULT ''",
            };
            if (in_array($type, ['date', 'datetime'], true)) $c[] = "KEY (`$f`)";
        }
        foreach ($m['hidden'] as $f => $def) $c[] = "`$f` $def";
        $c[] = 'created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP';
        $sql[$m['table']] = $c;
    }
    $sql['doc_files'] = ['id INT AUTO_INCREMENT PRIMARY KEY', 'doc_id INT NOT NULL, KEY (doc_id), FOREIGN KEY (doc_id) REFERENCES `' . PRE . 'docs` (id) ON DELETE CASCADE', '`name` VARCHAR(255) NOT NULL', '`path` CHAR(32) NOT NULL', '`size` BIGINT NOT NULL DEFAULT 0', "`kind` VARCHAR(10) NOT NULL DEFAULT ''", "`mime` VARCHAR(80) NOT NULL DEFAULT ''", '`downloads` INT NOT NULL DEFAULT 0', 'created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP'];
    // beneficiaries must exist before the shares that point to them
    if (isset($sql['shares'])) { $s = $sql['shares']; unset($sql['shares']); $sql['shares'] = $s; }
    return $sql;
}

function create_tables(PDO $pdo): void
{
    foreach (table_defs() as $t => $def) $pdo->exec('CREATE TABLE IF NOT EXISTS `' . PRE . "$t` (" . implode(', ', $def) . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

/** After an update, add any new tables and columns. Existing records are left as they are. */
function upgrade(): void
{
    $v = md5(md5_file(__DIR__ . '/modules.php') . md5_file(__FILE__));
    if (setting('schema') === $v) return;
    $pdo = db();
    $new = !val('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?', [PRE . 'links']);
    create_tables($pdo);
    if ($new) starter_pages($pdo);
    foreach (table_defs() as $t => $def) {
        $have = array_column(rows('SELECT column_name c FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=?', [PRE . $t]), 'c');
        foreach ($def as $c) if (preg_match('/^`(\w+)` ([^`]+)$/', $c, $x) && !in_array($x[1], $have, true)) $pdo->exec('ALTER TABLE `' . PRE . "$t` ADD COLUMN $c");
    }
    if (!val("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name='extra'", [PRE . 'outbox'])) $pdo->exec('ALTER TABLE `' . PRE . 'outbox` ADD COLUMN extra MEDIUMTEXT NULL AFTER body');
    if (!val('SELECT COUNT(*) FROM {users} WHERE owner=1')) q('UPDATE {users} SET owner=1 ORDER BY id LIMIT 1'); // the first login is yours
    fill_pages($pdo);
    set_setting('schema', $v);
}

/** The columns of a module's table that hold long text. */
function long_texts(string $t): array { return array_keys(array_filter(module($t)['fields'], fn($f) => in_array($f[0], ['textarea', 'images'], true))); }

function seed(PDO $pdo, array $extra): void
{
    $set = $pdo->prepare('INSERT IGNORE INTO `' . PRE . 'settings` (k,v) VALUES (?,?)');
    foreach ($extra + [
        'name' => 'Sammy Okoth Opiyo', 'roles' => "Web Developer\nGraphic Designer\nSoftware Developer\nCEO, Shanfix Technology", 'company' => 'Shanfix Technology',
        'phone1' => '+254 793 772 440', 'phone1_label' => 'Kenya', 'phone2' => '+974 6698 8764', 'phone2_label' => 'Qatar', 'location' => 'Kenya and Qatar',
        'about_kicker' => 'Developer, designer, founder', 'stats' => "7+ | years of experience\n3 | disciplines: web, software and design\n2 | countries: Kenya and Qatar", 'about_title' => 'I design it, then I build it',
        'about_text' => "I'm Sammy, a web developer and graphic designer with over 7 years of experience, and the CEO of Shanfix Technology.\n\nMost projects lose something between the designer and the developer. With me they are the same person: the logo, the layout and the code behind it come from one desk, so what you approve is what goes live.",
        'about_points' => "Websites and web applications\nCustom business software\nLogos, branding and print design",
        'work_title' => 'My work', 'work_intro' => 'A selection of websites, software and design projects.',
        'contact_title' => "Let's talk about your project", 'contact_text' => 'Tell me what you need built or designed. WhatsApp is the fastest way to reach me, or send a message here.',
        'footer' => 'Web development, software and graphic design', 'accent' => '#ff014f', 'theme' => 'dark', 'show_blog' => '1',
        'seo_title' => 'Sammy Okoth Opiyo | Web Developer and Graphic Designer', 'seo_desc' => 'Web developer and graphic designer in Kenya and Qatar, CEO of Shanfix Technology. Over 7 years building websites, software and brands. Chat on WhatsApp.',
        'timezone' => 'Africa/Nairobi', 'currency' => 'KES', 'digest_hour' => '7', 'digest_on' => '1',
    ] as $k => $v) $set->execute([$k, $v]);

    $cu = $pdo->prepare('INSERT IGNORE INTO `' . PRE . 'currencies` VALUES (?,?)');
    foreach (['KES' => 1, 'QAR' => 35.5, 'USD' => 129] as $c => $r) $cu->execute([$c, $r]);

    $add = function (string $t, array $cols, array $data) use ($pdo) {
        if ($pdo->query('SELECT COUNT(*) FROM `' . PRE . "$t`")->fetchColumn()) return;
        $no = array_values(array_diff(long_texts($t), $cols)); // long texts have no default of their own
        $st = $pdo->prepare('INSERT INTO `' . PRE . "$t` (" . implode(',', [...$cols, ...$no]) . ') VALUES (' . implode(',', array_fill(0, count($cols) + count($no), '?')) . ')');
        foreach ($data as $r) $st->execute([...$r, ...array_fill(0, count($no), '')]);
    };
    $add('services', ['title', 'icon', 'summary', 'sort', 'live'], [
        ['Web development', 'code', 'Company websites, online shops and web portals that load fast, work on every phone and are easy for you to update.', 1, 1],
        ['Software development', 'server', 'Custom systems for running a business: sales, stock, payments, staff and reports, built around how you already work.', 2, 1],
        ['Graphic design', 'pen-tool', 'Posters, flyers, social media artwork and company profiles, ready for both print and screen.', 3, 1],
        ['Logo and brand identity', 'palette', 'A logo, colours and type that hold together everywhere, from a business card to a signboard.', 4, 1],
    ]);
    $add('experience', ['kind', 'title', 'place', 'period', 'summary', 'sort', 'live'], [
        ['job', 'Chief Executive Officer', 'Shanfix Technology', 'Present', 'Leading a technology company that delivers websites, software and design for its clients.', 1, 1],
        ['job', 'Web and software developer', 'Shanfix Technology', '7+ years', 'Planning, building and supporting websites and business systems from first sketch to launch.', 2, 1],
        ['job', 'Graphic designer', 'Shanfix Technology', '7+ years', 'Brand identities, marketing artwork and interface design.', 3, 1],
    ]);
    $add('skills', ['name', 'kind', 'level', 'sort'], [
        ['PHP and MySQL', 'dev', 90, 1], ['HTML and CSS', 'dev', 95, 2], ['JavaScript', 'dev', 85, 3], ['Software development', 'dev', 85, 4],
        ['Photoshop', 'design', 90, 1], ['Illustrator', 'design', 90, 2], ['Logo and branding', 'design', 90, 3], ['Interface design', 'design', 85, 4],
    ]);
    starter_pages($pdo);
    fill_pages($pdo);
}

/** First links and first card, made from what the website already says. */
function starter_pages(PDO $pdo): void
{
    $s = $pdo->query('SELECT k, v FROM `' . PRE . 'settings`')->fetchAll(PDO::FETCH_KEY_PAIR);
    $add = function (string $t, array $r) use ($pdo) {
        $r += array_fill_keys(long_texts($t), '');
        $st = $pdo->prepare('INSERT INTO `' . PRE . "$t` (`" . implode('`,`', array_keys($r)) . '`) VALUES (' . implode(',', array_fill(0, count($r), '?')) . ')');
        $st->execute(array_values($r));
    };
    $none = fn(string $t) => !$pdo->query('SELECT COUNT(*) FROM `' . PRE . "$t`")->fetchColumn();
    if ($none('links')) {
        $n = 0;
        $add('links', ['kind' => 'page', 'title' => 'Visit my website', 'page' => '', 'note' => 'Services, resume and work', 'featured' => 1, 'live' => 1, 'sort' => ++$n]);
        foreach (['1', '2'] as $i) if (($p = $s["phone$i"] ?? '') !== '') $add('links', ['kind' => 'link', 'title' => 'Chat on WhatsApp' . (($l = $s["phone{$i}_label"] ?? '') !== '' ? ", $l" : ''), 'url' => wa($p), 'note' => $p, 'live' => 1, 'sort' => ++$n]);
        $add('links', ['kind' => 'page', 'title' => 'Save my business card', 'page' => 'cards', 'note' => 'Download it or add me to your contacts', 'live' => 1, 'sort' => ++$n]);
        $add('links', ['kind' => 'page', 'title' => 'Send me a message', 'page' => '#contact', 'live' => 1, 'sort' => ++$n]);
    }
    if ($none('cards')) {
        $svc = $pdo->query('SELECT title FROM `' . PRE . 'services` WHERE live=1 ORDER BY sort, id LIMIT 4')->fetchAll(PDO::FETCH_COLUMN);
        $name = $s['name'] ?? 'My name'; $co = $s['company'] ?? '';
        $add('cards', ['design' => 'studio', 'color1' => $s['accent'] ?? '#ff014f', 'color2' => '#1b1d21', 'name' => $name, 'job' => $co !== '' ? 'Chief Executive Officer' : (lines($s['roles'] ?? '')[0] ?? ''), 'company' => $co, 'tagline' => $s['footer'] ?? '',
            'phone' => $s['phone1'] ?? '', 'phone2' => $s['phone2'] ?? '', 'whatsapp' => $s['phone1'] ?? '', 'email' => $s['email'] ?? '', 'address' => $s['location'] ?? '', 'services' => implode("\n", $svc), 'live' => 1, 'sort' => 1, 'slug' => slugify($name)]);
    }
}

/** Gives services, projects and articles an address, and the starter services a page. Anything you have written is left alone. */
function fill_pages(PDO $pdo): void
{
    foreach (['services', 'products', 'projects', 'posts'] as $t) {
        $used = $pdo->query('SELECT slug FROM `' . PRE . "$t` WHERE slug<>''")->fetchAll(PDO::FETCH_COLUMN);
        $set = $pdo->prepare('UPDATE `' . PRE . "$t` SET slug=? WHERE id=?");
        foreach ($pdo->query('SELECT id, title FROM `' . PRE . "$t` WHERE slug='' ORDER BY id")->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $base = slugify($r['title']); for ($s = $base, $n = 2; in_array($s, $used, true); $n++) $s = "$base-$n";
            $set->execute([$s, $r['id']]); $used[] = $s;
        }
    }
    $set = $pdo->prepare('UPDATE `' . PRE . "services` SET body=? WHERE title=? AND body=''");
    foreach (SERVICE_PAGES as $title => $body) $set->execute([$body, $title]);
    $set = $pdo->prepare('UPDATE `' . PRE . "services` SET category=? WHERE title=? AND category=''");
    foreach (['Web development' => 'Websites and software', 'Software development' => 'Websites and software', 'Graphic design' => 'Design and branding', 'Logo and brand identity' => 'Design and branding'] as $t => $c) $set->execute([$c, $t]);
    // the first description did not say where I work, which is what people search for
    $pdo->prepare('UPDATE `' . PRE . "settings` SET v=? WHERE k='seo_desc' AND v=?")->execute(['Web developer and graphic designer in Kenya and Qatar, CEO of Shanfix Technology. Over 7 years building websites, software and brands. Chat on WhatsApp.', 'Web developer, graphic designer and CEO of Shanfix Technology. Over 7 years building websites, software and brands.']);
}

const SERVICE_PAGES = [
'Web development' => <<<'T'
Your website is often the first thing a customer checks before they call. I design and build websites that make that first look count, and that you can keep up to date without calling a developer each time.

## What I build

- **Company websites** that explain what you do and make it easy to contact you
- **Online shops** with products, orders and payments
- **Web portals** where customers, members or staff sign in
- **Landing pages** for a product, an event or a campaign

## What every website gets

- A design made for your business, not a template with your name on it
- Pages that work properly on phones, where many of your visitors will be
- Titles, descriptions and a site map that search engines can read
- An admin area, so you can change text and photos yourself
- Help with your domain, hosting and business email

## How we work

First we talk about your business and what the website must achieve. I then show you a design to comment on, and build it once you approve it. You see the site on a private address before it goes live, and I show you how to manage it.

## What I need from you

Your logo if you have one, photos of your work, and a short description of your services. If you have none of these yet, I can design the logo and help with the wording.
T,
'Software development' => <<<'T'
When a business outgrows notebooks and spreadsheets, ready-made software rarely fits the way it works. I build systems around the steps your team already follows, so there is less to learn and nothing you do not need.

## Systems I build

- **Sales and stock**: what was sold, what is left and what to order
- **Payments and invoices**: who has paid, who owes you, and receipts to match
- **Staff and customer records**, with each person seeing only what they should
- **Reports** that show how the business is doing without hours of adding up
- **SMS and email messages** sent from the system, such as reminders and receipts

## How a project runs

- I learn how you work today and where time or money is lost
- We agree in writing on what the first version will do
- You try the parts as they are finished, instead of waiting for the end
- Your existing records are moved in, and your team is shown how to use it
- I stay available for support and new features

## Works where you work

The systems run in a browser, so your team can use them on a computer or a phone, in the office or away from it. Your data is protected by sign in, and can be backed up.
T,
'Graphic design' => <<<'T'
Good design gets a message understood quickly. I design artwork that looks like it comes from one business, whether someone meets you on a poster, a phone screen or a company profile.

## What I design

- **Posters and flyers** for events, offers and announcements
- **Social media artwork**, in the right size for each platform
- **Company profiles and brochures** to send with a proposal
- **Banners, roll-ups and signs** for shops, offices and events
- **Business cards, letterheads and certificates**

## Files you receive

- Print files with the correct size, colours and bleed for your printer
- Light versions for WhatsApp, websites and social media
- The same design in several sizes when you need it

## How it works

Send me the text, the purpose and any photos or colours you already use. I send a first design, you tell me what to change, and I prepare the final files once you approve.
T,
'Logo and brand identity' => <<<'T'
A logo is only the start. A brand is recognised when the colours, the type and the logo stay the same everywhere, from a business card to a signboard. I design all of it together, so it holds.

## What is included

- **A logo** that stays clear when it is very small or in one colour
- **Versions** for light and dark backgrounds, and for square spaces such as a profile picture
- **Colours**, with their exact codes for print and for screens
- **Type** for headings and for reading
- **A short guide** that shows your team and your printer how to use it all

## Where it is used

I can carry the brand on to business cards, letterheads, social media pages, uniforms, vehicles, packaging and your website. As I also build websites, the design you approve is the one that appears online.

## How we start

Tell me what your business does, who your customers are and which brands you admire. I use that to prepare ideas, we choose one direction, and I refine it with you until it is right.
T,
];
