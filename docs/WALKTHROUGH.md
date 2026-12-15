# Walkthrough

Where each rubric area lives, and talking points for the demo. Line numbers are approximate; search for the function name if they drift.

## Rubric map

| Rubric area | Show in the app | Show in the code |
|---|---|---|
| **Requirements & functionality (25)** | Dashboard, Inbox filters, Deals, Rules, Snoozed, Monster, Connect, Admin | `index.php` (route table), `src/Controllers/*` |
| PHP functions + OOP | | `src/helpers.php` (e, url, asset); classes in `src/Core`, `src/Repositories`, `src/Services`; interface `src/Mail/EmailSource.php` with two implementations |
| Full CRUD | Add/edit/delete an email, rule, deal, category, reminder, user | `InboxController::create/edit/delete`, `RuleController`, `DealController`, `CategoryController`, `ReminderController`, `AdminController` |
| GET + POST forms with validation | Inbox filter form (GET); every edit form (POST); submit an empty form to see errors | `src/Core/Validator.php`; e.g. `InboxController::validate()` |
| **Code quality (20)** | | Thin controllers, repositories for SQL, services for logic. Base `Repository` helpers (`src/Repositories/Repository.php`). Header comment on every class. |
| **Database design (15)** | phpMyAdmin: 15 tables with foreign keys | `database/tools/schema.sql`; unique key that enforces "one reward per email": `xp_events.uq_xp_email` (schema.sql ~line 200) |
| **Security (15)** | Register two accounts; as the second, open an email URL from the first → 403 | See "Security" below |
| **UI & experience (10)** | Archive an email in the Inbox; 360px layout; reduced motion | `assets/css/app.css` (tokens at the top), `assets/js/motion/*`, `DESIGN.md` |
| **Testing & error handling (10)** | `index.php?page=nope` → friendly 404; stop MySQL → friendly 500 | `src/Core/ErrorHandler.php`, `storage/logs/siftly.log`, `tests/http_test.php` (128 checks), `tests/security_scan.php` |
| **Docs & presentation (5)** | | `README.md`, this file, `docs/DECISIONS.md` |

## Security, file by file

- **Prepared statements, emulation off:** `src/Core/Database.php:32`. Every query goes through `Repository::one/all/run` with `?` placeholders.
- **Users only see their own rows:** every repository method takes `$userId` and puts it in the `WHERE` (e.g. `EmailRepository::find`, line ~96). IDs from the URL go through `Controller::owned()` (`src/Controllers/Controller.php:74`), which returns 403 and logs `access.denied` when the row belongs to someone else.
- **Passwords:** `password_hash` in `UserRepository::create`; `password_verify` in `Auth::attempt` (`src/Core/Auth.php:23`), which also rehashes old hashes and compares against a dummy hash when the email doesn't exist, so timing doesn't reveal accounts.
- **Sessions:** `Session::start` (`src/Core/Session.php:13`) sets HttpOnly and SameSite=Lax cookies, strict mode; `session_regenerate_id(true)` on login (`Auth::login`, line 58).
- **Login throttling:** 5 failures per email+IP in 15 minutes (`UserRepository::recentFailedLogins`, table `login_attempts`).
- **CSRF:** one token per session (`src/Core/Csrf.php`), checked for every POST in one place: `Router::dispatch` (`src/Core/Router.php:50`). Each controller declares which actions are POST-only.
- **Roles:** `admin` pages go through `Auth::requireAdmin()` from the route table in `index.php`.
- **Output escaping:** `e()` (`src/helpers.php:64`) on every value in every template; `tests/security_scan.php` checks it. Email bodies are printed as escaped plain text; HTML mail is stripped to text in `EmlParser::htmlToText`.
- **Uploads:** `ImportService::validateUpload` (line ~56) checks the upload error, `is_uploaded_file`, size, extension, and the real type sniffed with `finfo`, and rejects binary content.
- **Secrets:** IMAP app passwords are encrypted with AES-256-GCM (`src/Core/Crypto.php`); the key is generated into `storage/app.key`, which never ships.
- **Errors:** `display_errors` off; `ErrorHandler` logs details and shows a friendly page; database errors never reach the browser.
- **Headers:** Content-Security-Policy, `nosniff`, `X-Frame-Options` in `src/bootstrap.php`; `.htaccess` files deny direct access to `config/`, `src/`, `storage/`, `database/`.

## Database diagram in words

- A **user** has one **monster**, many **email_accounts** (demo, import, IMAP), many **categories**, **emails**, **rules**, **deals**, **reminders**, **xp_events**, **user_items** and **user_achievements**. Deleting a user cascades to all of it.
- An **email** belongs to a user, optionally to an **email_account** and a **category**. `(user_id, message_uid)` is unique, so importing the same message twice does nothing.
- A **deal** optionally points at the email it was found in (one deal per email).
- A **reminder** points at an email; while `remind_at` is in the future, the email is hidden from the inbox.
- A **rule** optionally points at the category it files mail into.
- **xp_events** is the points ledger. `UNIQUE (user_id, email_id, kind)` is the rule "each email earns each reward once".
- **achievements** (8) and **shop_items** (10) are catalog tables; **user_achievements** and **user_items** are the many-to-many joins. `user_items.price_paid` makes "spendable = total XP − spent" a single query.
- **login_attempts** backs throttling; **audit_log** is the admin's activity feed.

## How login and sessions work

1. `GET index.php?page=login` shows the form with a hidden CSRF token.
2. `POST` → `Router` verifies the token → `AuthController` validates the fields → `Auth::attempt()`:
   checks throttling, loads the user by email, `password_verify`, records the attempt.
3. On success, `Auth::login()` regenerates the session ID, stores only `user_id` in `$_SESSION`, and rotates the CSRF token.
4. On every request, `Auth::user()` reloads the user from the database, so a deactivated or deleted user is signed out on their next click.
5. Logout is a POST (with CSRF) that destroys the session and its cookie.

## Talking points

- **Why a front controller and `?page=`:** one entry point, works from any subfolder with no `mod_rewrite`, and CSRF/role checks happen in one place.
- **Why the XP rule is in the database:** the unique key makes double rewards impossible even with two tabs or a double-click. The code reads `rowCount()` to know if points were added.
- **Why the shop guard is SQL:** `INSERT ... SELECT ... WHERE price <= total − spent` plus a row lock. The test fires 9 purchases at once and the balance never goes below zero.
- **Why one import pipeline:** demo, CSV, `.eml`, manual add and IMAP all call `ImportService::ingest`: dedupe → rules → deal detector.
- **The sand engine:** typed arrays for grain data, a few shared values tweened by GSAP, one ticker for every canvas, 4 colour batches per frame. It measured about 1.4ms per frame for 4,000 ambient grains and 0.6ms for the monster.
- **Accessibility:** every gesture has a button; the mood and its reason are written in a `role="status"` line ("Dune is worried: 16 unread emails.") and the level is in the top bar; reduced motion gives instant changes and a still monster.

## Demo script (5 minutes)

1. Register an account. Open **Demo** in the top bar, click **Load sample data**, then set Level 4 with 85 points. The dashboard shows today's date and numbers, and the status line says the monster's mood and why.
2. Inbox → archive three emails. Each one breaks into sand and falls through the sieve into the monster. The first pays a streak bonus; on the third the monster reaches level 5, morphs from a mound into a creature, and Shapeshifter unlocks.
3. Filter by Deals, then open Deals: codes unscramble; deals ending soon rise out of the sand. Save one (+8).
4. Rules → run rules. Import → upload `assets/samples/sample-deal.eml`; a deal is found.
5. Open an email and copy its URL. Sign out, register a second account, paste the URL → 403.
6. Open **Demo** in the top bar: set the level to 10 to show the guardian form, set Mood to Worried and Weather to Sandstorm, then put both back on Automatic.
7. Sign in as **admin** → Admin: edit a user, see the audit log, including the second account's denied access.
