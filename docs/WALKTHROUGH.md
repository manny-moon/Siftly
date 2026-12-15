# Walkthrough

Where each part of the rubric lives, plus stuff to talk about in the demo. To find code fast, search for the function name.

## Rubric map

| Rubric area | Show in the app | Show in the code |
|---|---|---|
| **Requirements & functionality (25)** | Dashboard, inbox filters, Deals, Rules, Snoozed, Monster, Connect, Admin | `index.php` (route table), `src/Controllers/*` |
| PHP functions + OOP | | `src/helpers.php` (`e`, `url`, `asset`), classes in `src/Core`, `src/Repositories`, `src/Services`, and the `src/Mail/EmailSource.php` interface with two implementations |
| Full CRUD | Add/edit/delete an email, rule, deal, category, reminder, user | `InboxController`, `RuleController`, `DealController`, `CategoryController`, `ReminderController`, `AdminController` |
| GET + POST forms with validation | Inbox filters (GET), every edit form (POST). Submit one empty to see the errors | `src/Core/Validator.php`, e.g. `InboxController::validate()` |
| **Code quality (20)** | | Thin controllers, repositories for SQL, services for logic. Shared query helpers in `src/Repositories/Repository.php` |
| **Database design (15)** | phpMyAdmin: 15 tables with foreign keys | `database/tools/schema.sql`. The "one reward per email" rule is the `uq_xp_email` key on `xp_events` |
| **Security (15)** | Register two accounts, then as the second one open an email URL from the first → 403 | See Security below |
| **UI & experience (10)** | Archive an email, phone width, reduced motion | `assets/css/app.css` (tokens at the top), `assets/js/motion/*` |
| **Testing & error handling (10)** | `index.php?page=nope` → friendly 404, stop MySQL → friendly 500 | `src/Core/ErrorHandler.php`, `storage/logs/siftly.log`, `tests/http_test.php` (128 checks), `tests/security_scan.php` |
| **Docs & presentation (5)** | | `README.md`, this file, `docs/DECISIONS.md` |

## Security

- **Prepared statements with emulation off:** `Database::connection()`. Every query goes through `Repository::one/all/run` with `?` placeholders.
- **You only see your own rows:** every repository method takes `$userId` and puts it in the `WHERE` (e.g. `EmailRepository::find`). Ids from the URL go through `Controller::owned()`, which returns 403 and logs `access.denied` if the row is someone else's.
- **Passwords:** `password_hash` in `UserRepository::create`, `password_verify` in `Auth::attempt`. When the email doesn't exist it checks a dummy hash anyway, so the timing doesn't give away who has an account.
- **Sessions:** `Session::start` sets HttpOnly and SameSite=Lax cookies in strict mode, and `Auth::login` calls `session_regenerate_id(true)`.
- **Sign-in throttling:** 5 failures per email + IP in 15 minutes (`UserRepository::recentFailedLogins`, the `login_attempts` table).
- **CSRF:** one token per session (`src/Core/Csrf.php`), checked for every POST in one place, `Router::dispatch`. Each controller says which actions are POST-only.
- **Roles:** admin pages are marked `admin` in the route table in `index.php`, and the router checks that before anything runs.
- **Escaping:** `e()` on every value in every template, and `tests/security_scan.php` checks for it. Email bodies print as escaped plain text, and HTML mail gets stripped to text in `EmlParser`.
- **Uploads:** `ImportService::validateUpload` checks the upload error, `is_uploaded_file`, size, extension and the real type (sniffed with `finfo`), and turns away binary files.
- **Secrets:** IMAP app passwords are encrypted with AES-256-GCM (`src/Core/Crypto.php`). The key gets generated into `storage/app.key`, which never ships.
- **Errors:** `display_errors` is off. `ErrorHandler` logs the details and shows a friendly page, and database errors never reach the browser.
- **Headers:** Content-Security-Policy, `nosniff` and `X-Frame-Options` in `src/bootstrap.php`. The `.htaccess` files block direct access to `config/`, `src/`, `storage/`, `database/` and the rest.

## The database in words

- A **user** has one **monster** and lots of **email_accounts** (demo, import, IMAP), **categories**, **emails**, **rules**, **deals**, **reminders**, **xp_events**, **user_items** and **user_achievements**. Delete a user and all of it goes too.
- An **email** belongs to a user, and maybe to an **email_account** and a **category**. `(user_id, message_uid)` is unique, so importing the same message twice does nothing.
- A **deal** can point at the email it came from (one deal per email).
- A **reminder** points at an email. While `remind_at` is in the future, the email's hidden from the inbox.
- A **rule** can point at the category it files mail into.
- **xp_events** is the points ledger. `UNIQUE (user_id, email_id, kind)` is the "each email pays each reward once" rule.
- **achievements** (8) and **shop_items** (10) are fixed lists, and **user_achievements** and **user_items** link them to users. Storing `price_paid` makes "points you can spend = total − spent" one query.
- **login_attempts** is for throttling, **audit_log** is the admin's activity feed.

## How sign-in works

1. `GET index.php?page=login` shows the form with a hidden CSRF token.
2. On `POST`, the router checks the token, `AuthController` checks the fields, then `Auth::attempt()` checks throttling, loads the user, runs `password_verify` and records the attempt.
3. If it works, `Auth::login()` makes a new session id, stores only `user_id` in the session and rotates the CSRF token.
4. Every request, `Auth::user()` reloads the user from the database, so if someone gets switched off or deleted they're out on their next click.
5. Sign out is a POST (with CSRF) that destroys the session and its cookie.

## Stuff to talk about

- **Why one `index.php` with `?page=`:** one way in, it works from any folder without `mod_rewrite`, and the CSRF and role checks happen in one spot.
- **Why the points rule lives in the database:** the unique key makes double rewards impossible, even with two tabs open or a double-click. The code checks `rowCount()` to see whether points were added.
- **Why the shop guard is SQL:** `INSERT ... SELECT ... WHERE price <= total − spent` plus a row lock. The tests fire 9 purchases at once and the balance never goes below zero.
- **Why one import pipeline:** demo, CSV, `.eml`, adding by hand and IMAP all call `ImportService::ingest`: dedupe, then rules, then the deal finder.
- **The sand:** grain data in typed arrays, a few shared values tweened by GSAP, one ticker for every canvas, 4 color batches per frame. We measured about 1.4ms a frame for 4,000 background grains and 0.6ms for the monster.
- **Accessibility:** every drag has a button, the mood and why are written out in a `role="status"` line ("Dune is worried: 16 unread emails."), the level's in the top bar, and reduced motion means instant changes and a still monster.

## Demo script (5 minutes)

1. Register an account. Open **Demo**, hit **Load sample data**, then set Level 4 with 85 points. The dashboard shows today's date and numbers, and the status line says the monster's mood and why.
2. Inbox: archive three emails. Each one crumbles into sand and falls through the sieve into the monster. The first one pays a streak bonus, and on the third the monster hits level 5, changes from a mound into a creature, and Shapeshifter unlocks.
3. Filter by Deals, then open Deals: the codes unscramble and deals ending soon rise out of the sand. Save one (+8).
4. Rules → Run rules. Import → upload `assets/samples/sample-deal.eml` and a deal shows up.
5. Open an email and copy its URL. Sign out, register a second account, paste the URL → 403.
6. Open **Demo** again: set the level to 10 to show the guardian form, set the mood to Worried and the weather to Sandstorm, then put both back on Automatic.
7. Sign in as **admin** → Admin: edit a user and show the audit log, including the second account's blocked attempt.
