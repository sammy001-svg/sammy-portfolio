# Sammy Okoth Opiyo: website and private office

PHP 8.1+ and MySQL. No other software is needed.

## Try it on this computer
1. Open the XAMPP control panel and start **MySQL**.
2. Double-click `start-local.bat`.
3. Fill in the setup page. The database details are already filled in for XAMPP. Choose your own username and password.

## Put it on cPanel
1. **MySQL Databases**: create a database and a user, then add the user to the database with **All privileges**.
2. **File Manager**: open `public_html`, upload `sammy-website.zip`, and extract it there. Turn on "Show hidden files" and check that `.htaccess` is there. Delete the zip afterwards. `index.php` must be directly inside your web folder, not in a second `public_html` inside it. Never upload `config/config.php` or the `before-...`, `previous-...` and `second-design` folders from your computer.
3. **Select PHP Version**: choose 8.1 or newer. Make sure `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `curl` and `openssl` are ticked.
4. **SSL/TLS Status**: run AutoSSL so the site opens with https. Do this before you sign in.
5. Open your domain straight away. The setup page appears once; enter the database details and choose your login. If it says a folder is missing or locked, create that folder in File Manager, or set its permissions to 755, and reload.
6. **Cron Jobs**: every 5 minutes, run the command shown in the office under Settings, Reminders. It sends your reminders by email and SMS. Without it, they are only sent while the office is open.
7. **Email Accounts**: create a mailbox, then enter it in the office under Settings, Email, and press "Save and send me a test".

## Updating a site that is already online
1. Back up the database and files first (cPanel > **Backup**).
2. Upload and extract `sammy-website.zip` over the old files. Your login, records and photos are kept.
3. Open the office once. New database fields are added by themselves.

## SMS through Shanfix SMS
- In the office, open Settings, SMS. Enter the Client ID and API key from the API page at sms.shanfixtechnology.com, then press "Save and test".
- SMS reaches Kenyan mobile numbers only. For other countries use email or the WhatsApp buttons.
- **SMS and email** in the menu shows every message and its status. Messages that fail can be sent again.
- The API key and mailbox password are stored encrypted. If you delete `config/config.php` and run setup again, enter them again.

## Notifications
Open **Notifications** in the office menu. It lists every message the website and office can send, in two parts:
- **For me:** morning summary, reminders, schedule, birthdays, payments you owe, spending limits, website messages, quote requests, proposals, sodas, opened documents, new devices signed in, and low SMS units.
- **For other people:** thank you replies, quotation ready, order confirmed, proposal answers, payment reminders and receipts, and reminders you write for someone.

For each one, choose Email, SMS, both or Off. The choice saves itself. Press its name to see how the email and SMS look, change the words, or send yourself a test. Words in braces, such as `{name}`, are replaced with the real details.

- **Quote requests, proposals and sodas:** keep "Tell them" on when you change the status and they are informed. Add your price to a quote first and it is included.
- **Announcements:** write once and send to everyone who signed up. They go out in groups of 40 every five minutes, between 8:00 and 20:00.
- **Subscribers:** people sign up at `/updates` on your website and must confirm first. Every announcement has a link to stop.
- To stop abuse, one address gets at most 3 automatic replies a day, and automatic SMS to visitors has a daily limit (Settings, Reminders and letters).

## Install as an app
Needs https (or localhost). Open the website or the office, then:
- Android: Chrome menu, **Install app**. iPhone: Safari, **Share**, **Add to Home Screen**. Computer: the install icon in the address bar of Chrome or Edge.
- The website and the office install as two separate apps. The website keeps working offline. The office needs a connection, because your records are never stored on the device.

## Links page and digital cards
- Addresses to share: `yourdomain.com/links`, `yourdomain.com/cards`, and `yourdomain.com/card-your-name` for one card.
- In the office, open **Links page** or **Digital cards** under Website. Drag the handle to arrange them.
- Download or print cards only after the site is on your domain: the QR code holds the site's address. If **Website address** in Website content is filled in with your domain, that address is used.
- A card's address stays the same when you edit the card, so printed QR codes keep working. Deleting the card breaks them.
- The PDF is 90 x 55 mm with 3 mm of bleed for the printer.

## Search engines
Do these once, after the website is on your domain with https:
1. In the office, open **Search engines** under Website, press **Edit titles and pictures**, and set **Website address** to `https://yourdomain.com`.
2. In Google Search Console, add your domain. If it asks for an HTML tag, paste it into **Google Search Console code** on the same form. Then submit `https://yourdomain.com/sitemap.xml` under Sitemaps.
3. Press **Send my pages** to tell Bing and others. Do it again after you publish something new.
- Each service, project and article gets its own page and address once you write its text. The site map, share pictures and Google details update by themselves.
- Visitors have their own list of pages at `/site-map`.

## Marketplace, partners and projects

The profile card has four buttons: WhatsApp, My Marketplace, Partner and My Projects. You manage what is behind them under **Marketplace** and **Website** in the office.

- **Services and Products**: give each one a category, price, main picture and up to 12 more. Leave the price empty to show "Ask for a price". Tick "Show in the moving banner" to put it in the banner at the top.
- **Projects**: the header image goes across the top of the project page. "Project website" becomes the button that opens in a new tab.
- **Quote requests, Project proposals and Sodas** arrive in the office. Open one to reply by WhatsApp, SMS or email, or to change its status. Choose email or SMS alerts in Notifications.

### Receiving sodas by M-Pesa

1. You need a Paybill or a Buy Goods till. A personal M-Pesa number cannot be used for this.
2. Sign up at https://developer.safaricom.co.ke, create an app with "Lipa na M-Pesa Online", and ask to go live with your Paybill or till. Safaricom then gives you a consumer key, a consumer secret and a passkey.
3. In the office open Settings, M-Pesa. Enter them, choose Live, and press "Save and test".
4. The website must be online with https, because Safaricom sends the result of each payment to it. Send yourself KES 1 to confirm that it works.

For bank transfers fill in Settings, Bank details. A method you have not set up is not shown to visitors. Sodas are not added to your Income page; add them there if you want them counted.

## Visitors
- Office, Website, **Visitors** shows how many people came, which pages they open, where they come from, and which pages bring messages, quote requests, calls and WhatsApp chats.
- No cookies are used for counting and no addresses are kept. Robots, your own visits, and people whose browser asks not to be tracked are left out. **Stop counting** turns it off.
- To see which advert or post works, add `?utm_source=flyer` (any word) to the link you share.

## Booking calls
- Off until you switch it on: Office, Settings, **Call booking**. Choose days, hours, the length of a call and the ways to talk. The website then shows **Book a call**, at `yourdomain.com/book`.
- Times in your Schedule are never offered, and two people cannot take the same time. Visitors can cancel from their own private page.
- You and the visitor get messages when a call is booked, moved or cancelled, and a reminder before it. These need email or SMS and the cron job. Change them under Notifications.

## Case studies and articles
- In Projects, fill in the problem, what you did, the results (one per line, `40%|fewer missed visits`) and the client's words. Empty parts are not shown.
- In Blog, give each article a topic. Articles on the same topic are suggested to each other.

## Swahili and Arabic
- Visitors choose EN, SW or AR on the website. Menus, forms, replies and the first texts of the website are translated in `app/lang/words.php`.
- When you change or add your own texts, translate them in the office under Website, **Languages**. What is missing shows in English. Each language can be turned off there.
- Emails, SMS, shared documents and the office are in English.

## Money reports
Office, Money, **Reports**: a month or a whole year, compared with the one before. Print it, save it as PDF or download a spreadsheet. Last month's totals can also be sent to you on the 1st (see Notifications).

## Staff accounts
- Office, **People** (in the menu under your picture): give someone a username, a password and only the parts they need. They cannot open, search or export anything else. Deleting records is a separate permission.
- Your own account is the owner. Only the owner sees Settings and People.

## Shared documents
- In the office, open **Shared documents** under Website, add files or write a message, and press **Create link**. Send the link by WhatsApp, SMS or email, or show its QR code. People open it without signing in.
- Optional for each share: a password, a last day, and view only (no download button). View only discourages copying but cannot fully prevent it.
- **Make a new link** stops the old one at once. Deleting a share deletes its files.
- Files are kept in `storage/shared/`, which cannot be opened directly. They use your hosting space.

## Your private office
- Address: `yourdomain.com/office/`. The website never links to it, and search engines are told to ignore it.
- To hide it better, rename the `office` folder in File Manager to something only you know. Everything keeps working.
- You are signed out after 2 hours without activity. Six wrong passwords block that connection for 15 minutes.

## Backups
Your records live in the database, `uploads/` (website images) `storage/private/` (family photos and documents) and `storage/shared/` (shared documents).
Use cPanel > **Backup** regularly, and keep a copy off the server.

## For developers
- `app/modules.php` defines every section: fields, lists and filters. New fields are added to the database the next time the office or the cron job runs.
- `app/office/` has the office pages, `index.php` the public site, `cron.php` the reminders. `app/due.php` decides what to send, `app/send.php` sends it. `app/notices.php` lists every notification with its wording, and `app/mail.php` draws the emails.
- `config/config.php` is created by setup and holds the database password. Do not share it.
- To run setup again, delete `config/config.php`. Existing data is kept and the existing login is required.
- Icons: Lucide (ISC) and Simple Icons (CC0). Fonts: Montserrat and Poppins (OFL).
