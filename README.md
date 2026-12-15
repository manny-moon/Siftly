# Siftly

Siftly sifts your inbox like sand. It sorts mail with categories and rules, catches deals and promo codes before they expire, shows you daily and weekly stats, and pays you in points for cleaning up. The points feed a little sand monster that grows and changes shape.

Our CIS 291 final project. Plain PHP 8 + MySQL/MariaDB (PDO), HTML, CSS, vanilla JS and GSAP. No Composer, no npm, no build step, and nothing loads from the internet.

## What you need

- PHP 8.0+ with `pdo_mysql`, `openssl`, `mbstring` and `fileinfo` (XAMPP has all of these on)
- MySQL 5.7+ or MariaDB 10.4+
- Apache (XAMPP) or anything that runs PHP. No `mod_rewrite` needed.
- Optional: PHP's `imap` extension, only if you want to connect a real mailbox

## Setup

1. **Copy the folder** so the app is at `C:\xampp\htdocs\siftly\` (the folder name doesn't matter).
2. **Import the database.** In phpMyAdmin go to **Import**, pick `database/siftly.sql` and hit **Go**. Or from a terminal:
   ```
   mysql -u root < database/siftly.sql
   ```
   That creates the `siftly` database, all 15 tables and the admin account. You can re-import any time to reset everything.
3. **Check the db settings.** `config/config.php` assumes stock XAMPP: host `127.0.0.1`, port `3306`, user `root`, no password, database `siftly`. If yours are different, copy `config/config.example.php` to `config/config.local.php` and change just what's different.
4. **Open it.** Start Apache and MySQL in XAMPP and go to `http://localhost/siftly/`.

No Apache? Run `php -S localhost:8000` from the folder *above* `siftly` and open `http://localhost:8000/siftly/`.

## Accounts

Only the admin ships: `admin@siftly.test` / `Admin123!`. That's what gets you into the Admin page (users and the audit log). Anyone who signs up is a regular user.

Everyone else just registers. To get some mail to play with, open **Demo** in the top bar and hit **Load sample data**. You get 24 made-up emails (all `.test` addresses), 4 categories and 6 rules.

## What it does

- **Accounts:** register, sign in, sign out, user and admin roles, sign-in throttling. Admins can add, edit, switch off and delete users.
- **Inbox:** search, and filter by unread, deals, newsletters, receipts, attachments, sender, date and category. Add, edit, delete, archive, mark read/unread, snooze and unsubscribe.
- **Connect:** the built-in demo mailbox, CSV or `.eml` import, or IMAP with an app password (stored encrypted with AES-256-GCM). If the `imap` extension is missing, it tells you.
- **Rules:** "if the sender/subject/body contains/is/starts with/ends with X, then file it, mark it read, tag it or archive it". They run on new mail or whenever you hit Run rules.
- **Deals:** finds promo codes, discounts and end dates in your mail. Save them, mark them used or dismiss them, copy codes.
- **Snooze:** hide an email until later. When it's due it comes back to the inbox and the dashboard.
- **Dashboard:** today's numbers, the week as a bar chart, your streak, top senders, what's due, deals ending soon, and a few suggestions.
- **Monster:** archiving is worth 5 points, saving a deal 8, unsubscribing 15, each once per email. Level = `floor(points / 100) + 1`. Your first reward each day adds a streak bonus (2 points per day in a row, up to 20). It changes shape at levels 5 and 10, and there are 8 badges and a 10-item shop (hats, scarves, sand colors, a charm).
- **Demo panel:** the **Demo** button in the top bar sets the level and points, pins the mood and the sandstorm, replays the animations and loads sample data. It only touches your own account. Turn it off with `'demo_tools' => false` in `config/config.local.php`.
- **The sand stuff:** sand drifting in the background that reacts to your cursor and to how messy your inbox is, a monster made of sand grains, and archived emails that crumble into sand and fall through a sieve into the monster. All of it is optional: the app works the same with reduced motion or with JS off.

## Where things are

```
siftly/
├── index.php        every request starts here (route table + dispatch)
├── config/          settings
├── src/
│   ├── bootstrap.php, helpers.php
│   ├── Core/          router, auth, session, csrf, database, validation, views, errors
│   ├── Controllers/   one per page
│   ├── Repositories/  all the sql (prepared statements)
│   ├── Services/      points, rules, deal finder, imports
│   └── Mail/          demo, imap and .eml sources
├── views/           templates (layouts, partials, a folder per page)
├── assets/          css, js, gsap, fonts, sample files
├── database/        siftly.sql (import this)
├── tests/           http_test.php, security_scan.php
├── docs/            decisions, walkthrough
└── storage/         logs and the generated encryption key
```

## Tests

With the app running at `http://127.0.0.1:8000/siftly`:

```
php tests/http_test.php http://127.0.0.1:8000/siftly
php tests/security_scan.php
```

Heads up: `http_test.php` **wipes the database** and re-imports `siftly.sql`. Then it runs 128 checks over HTTP: making two test users, sign-in, access control, CRUD with empty and nasty input, uploads, points and the shop's balance guard.

## If something's off

- **"Can't reach the database":** MySQL isn't running, `siftly.sql` wasn't imported, or the port or password in `config/config.local.php` is wrong. The details are in `storage/logs/siftly.log`.
- **Times are a few hours off:** set `'timezone'` in `config.local.php`, e.g. `'America/New_York'`.
- **IMAP sync is off:** turn on `extension=imap` in `php.ini` and restart Apache, or just use Import.

## Credits

GSAP 3.15 (Standard "No Charge" license, see `assets/vendor/gsap/LICENSE.md`). Gloock and Atkinson Hyperlegible fonts (SIL Open Font License, see `assets/fonts/`).
