# Siftly

An email companion that sifts your inbox like sand. It sorts mail with categories and rules, finds deals and promo codes before they expire, shows daily and weekly stats, and rewards cleanup with points for a pet sand monster that grows and changes form.

CIS 291 final project. Plain PHP 8 + MySQL/MariaDB (PDO), HTML, CSS, vanilla JavaScript and GSAP. No Composer, no npm, no build step, nothing loaded from the internet.

## Requirements

- PHP 8.0 or newer with `pdo_mysql`, `openssl`, `mbstring` and `fileinfo` (all on by default in XAMPP)
- MySQL 5.7+ or MariaDB 10.4+
- Apache (XAMPP) or any server that runs PHP. `mod_rewrite` is not needed.
- Optional: PHP's `imap` extension, only for connecting a real mailbox

## Setup

1. **Copy the folder.** Unzip so the app is at `C:\xampp\htdocs\siftly\` (any folder name works).
2. **Create the database.** In phpMyAdmin open **Import**, choose `database/siftly.sql` and click **Go**. Or from a terminal:
   ```
   mysql -u root < database/siftly.sql
   ```
   The script creates the `siftly` database, all 15 tables and the demo data. Running it again resets everything; it is safe to re-import.
3. **Check the connection settings.** `config/config.php` assumes a stock XAMPP install: host `127.0.0.1`, port `3306`, user `root`, empty password, database `siftly`. If yours differ, copy `config/config.example.php` to `config/config.local.php` and change only what's different.
4. **Open the app.** Start Apache and MySQL in the XAMPP control panel, then visit `http://localhost/siftly/`.

No Apache? From the folder *above* `siftly`, run `php -S localhost:8000` and open `http://localhost:8000/siftly/`.

## Test logins

| Role  | Email               | Password    | Notes |
|-------|---------------------|-------------|-------|
| User  | `demo@siftly.test`  | `Demo123!`  | Main demo: 110 emails, deals, rules, 6-day streak, level 4 (25 points from level 5) |
| User  | `sam@siftly.test`   | `Sam12345!` | Smaller inbox, used to show access control |
| Admin | `admin@siftly.test` | `Admin123!` | Admin page: user management and audit log |

All demo mail is fictional and uses `.test` domains.

## Features

- **Accounts:** register, log in, log out; user and admin roles; login throttling; admin can create, edit, switch off and delete users.
- **Inbox:** search and filter by unread, deals, newsletters, receipts, attachments, sender, date range and category; view, add, edit, delete, archive, mark read/unread, snooze, unsubscribe.
- **Connect an inbox:** demo mailbox (always works), CSV or `.eml` import, or IMAP with an app password (stored encrypted with AES-256-GCM). Missing `imap` extension is detected and explained.
- **Rules:** "if sender/subject/body contains/equals/starts with/ends with X, then file it / mark read / tag / archive". They run on every new email or on demand.
- **Deal finder:** detects promo codes, discounts and end dates in mail; save deals, mark used or dismissed, copy codes.
- **Snooze:** hide an email until later; due reminders come back to the inbox and dashboard.
- **Dashboard:** today's counts, the week as bars, streak, top senders, due reminders, deals ending soon, and recommendations.
- **Monster:** archiving earns 5 points, saving a deal 8, unsubscribing 15, each once per email. Level = `floor(points / 100) + 1`. The first reward each day adds a streak bonus (2 points per day in a row, up to 20). The monster changes form at levels 5 and 10, has 8 badges, and a 10-item shop (hats, scarves, sand tints, a charm).
- **Demo panel:** a **Demo** button in the top bar sets the monster's level and points, pins its mood and the sandstorm, and replays the level-up, sneeze and sand-burst animations. It only changes the signed-in user's own data. Turn it off with `'demo_tools' => false` in `config/config.local.php`.
- **Sand world:** ambient sand that reacts to the cursor and to how messy the inbox is, a sand monster made of grains, and an archive animation where the email breaks into sand and falls through a sieve into the monster. Everything works without animation, with `prefers-reduced-motion`, and without JavaScript.

## Project layout

```
index.php           front controller: index.php?page=...&action=...
config/             config.php (local defaults), config.example.php
src/Core/           Database, Auth, Session, Csrf, Validator, View, Router, ErrorHandler, Logger, Crypto
src/Repositories/   one class per table group; every query is a prepared statement scoped by user_id
src/Services/       XpService, StatsService, RuleEngine, DealDetector, ImportService, MonsterShapes
src/Mail/           EmailSource interface, DemoSource, ImapSource, EmlParser
src/Controllers/    one controller per page
views/              PHP templates, one folder per page
assets/             css, js (motion/ for GSAP + canvas), vendor/gsap, fonts, samples
database/           siftly.sql (+ tools/ to regenerate it)
tests/              http_test.php (end-to-end), security_scan.php (static checks)
docs/               PLAN, DECISIONS, WALKTHROUGH, OWNERSHIP
storage/            logs/ and the generated encryption key (not in the ZIP)
```

## Tests

With the app running on `http://127.0.0.1:8000/siftly`:

```
php tests/http_test.php http://127.0.0.1:8000/siftly
php tests/security_scan.php
```

`http_test.php` **resets the database** from `siftly.sql`, then runs 124 checks over HTTP: logins, access control, CRUD with empty and hostile input, uploads, XP rules and the shop's balance guard.

## Troubleshooting

- **"Can't reach the database"**: MySQL isn't running, `siftly.sql` wasn't imported, or the port/password in `config/config.local.php` is wrong. Details are in `storage/logs/siftly.log`.
- **Dates look hours off**: set `'timezone'` in `config.local.php` (e.g. `'America/New_York'`).
- **IMAP sync is disabled**: enable `extension=imap` in `php.ini` and restart Apache, or use Import.

## Credits

GSAP 3.15 (Standard "No Charge" license, see `assets/vendor/gsap/LICENSE.md`). Gloock and Atkinson Hyperlegible fonts (SIL Open Font License, see `assets/fonts/`).
