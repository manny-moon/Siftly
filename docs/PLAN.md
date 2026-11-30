# Siftly build plan

## Environment found (2026-11-30)

- PHP 8.2.12 (XAMPP) with `pdo_mysql`, `openssl`, `mbstring`, `fileinfo`. The `imap` extension is **not** installed, which is the common case, so the "extension missing" path gets tested for real.
- MariaDB 10.4.32 (XAMPP) on port 3306.
- Node 22 is available for tooling only (Impeccable, copying GSAP and font files). Nothing at runtime needs Node.

## Assumptions

- The starting `database/siftly.sql` and the clickable mockup were not in the repo. The students chose to have the SQL written from scratch, so the schema and seed below are new and follow the rules in the build prompt (XP values, unique reward key, level formula, 8 achievements, 10 shop items).
- The instructor imports `database/siftly.sql` into MySQL/MariaDB through phpMyAdmin or the `mysql` CLI. The script creates the `siftly` database if needed, so a different database name means editing `config/config.php`.
- The app runs from a subfolder such as `http://localhost/siftly/`. All URLs go through `url()` and `asset()`, and routing uses `index.php?page=...`, so `mod_rewrite` is not needed.
- The encryption key for stored IMAP secrets is generated on first use into `storage/app.key` (git-ignored), so no key ships in the ZIP.
- Local testing uses `php -S` with the project mounted at `/siftly/` to prove subfolder support, plus the XAMPP MariaDB.

## Phases

1. Orient: plan, assumptions, `.gitignore`, tool check.
2. Foundation: config, PDO, helpers, layout, tokens, fonts, PRODUCT.md, DESIGN.md.
3. Auth and data: SQL schema and seed, register/login/logout, roles, admin user CRUD.
4. Core features: inbox with filters, email CRUD, CSV/.eml import, categories, rules, deals, snooze, stats.
5. Gamification: XpService in a transaction, levels, achievements, shop.
6. Sand world: motion layer, SandField, monster, archive moment.
7. Real email: ImapSource, connect screen, encrypted secrets.
8. Harden and ship: audits, security grep, README, WALKTHROUGH, clean install test.

## Log

- Phase 1: environment checked, plan written, git initialised with `.gitignore`.
- Phase 2: foundation committed. Pages render from `/siftly/`; `php -l` passes on every file.
- Phase 3: schema (15 tables) and seed generated; all three logins work; sam gets 403 on demo's email.
- Phases 4-5: features and gamification. `tests/http_test.php` passes 114/114 (CRUD with empty/hostile/huge input, uploads, XP once per email, shop never below zero under 9 parallel buys).
- Phase 6: sand world. ~2ms per frame for both canvases at DPR 2; reduced motion verified (no loops, still monster); no overflow at 360px.
- Phase 7: IMAP with encrypted app passwords; the app runs fully without the imap extension (this machine lacks it).
- Phase 8: copy trimmed after review; detector findings fixed or justified in DESIGN.md; security scan clean; CSP + headers + .htaccess; docs written.
- Clean install: ZIP built with `git archive` (182 files, no .git/logs/key/local config); dropped the database, imported from the extracted copy, served it fresh: 114/114 tests pass.
