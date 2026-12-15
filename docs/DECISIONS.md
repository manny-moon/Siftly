# Decisions

The calls we made along the way and why.

## Data and back end

- **We wrote the SQL from scratch.** The starter `siftly.sql` was missing, so we made our own. `database/tools/build_seed.php` builds it from `schema.sql` plus the admin account, so PHP makes the password hash and nobody types one in by hand.
- **15 tables:** users, login_attempts, email_accounts, categories, emails, rules, deals, reminders, monsters, xp_events, achievements, user_achievements, shop_items, user_items, audit_log.
- **Sand monsters from the start.** `monsters.species` is `ENUM('dune','scarab','fennec')` and the shop sells sand colors (rose, black, gypsum, fulgurite) instead of fur colors. Re-importing drops and recreates every table, so there's never anything to migrate.
- **Level and form aren't stored.** Level is `floor(total points / 100) + 1`, worked out from `xp_events`, so it can't get out of sync. Form: mound (1-4), creature (5-9), guardian (10+).
- **Each email pays each reward once.** That's `UNIQUE (user_id, email_id, kind)` on `xp_events` plus `INSERT IGNORE`. `rowCount()` tells the code whether points actually got added.
- **The shop guard is in SQL.** `INSERT ... SELECT ... WHERE price <= total - spent`, after locking the user's row with `SELECT ... FOR UPDATE`, so two purchases at once can't spend the same points. The tests fire nine purchases at the same time to prove it.
- **Streak bonus.** Your first reward each day pays 2 points per day in a row, up to 20. It's a `streak_bonus` row with `bonus_day = CURDATE()`, and `UNIQUE (user_id, bonus_day)` keeps it to once a day, the same trick as the once-per-email rewards.
- **Only the admin account ships.** You need an admin to get into the Admin page and sign-ups are always regular users, so we seed `admin@siftly.test` and nobody else. For mail, there's **Load sample data** in the demo panel. It goes through the normal import (dedupe, rules, deal finder) and clicking it twice doesn't double anything.
- **The tests make their own users.** `http_test.php` registers two accounts, loads sample data into both, and writes a week of points history straight into `xp_events` so it can test the streak bonus and the level-up.
- **Demo panel.** For showing it off live: set the level and points, pin the mood and weather, replay animations. A level change is one `adjust` row in `xp_events` (the only kind that can be negative), so every point is still accounted for, and adjustments don't count toward today's points or the streak. Mood and weather live in the session only, and the status line says "(set in demo mode)". It's a normal POST with CSRF, only touches your own data, gets logged, and `'demo_tools' => false` turns it off (the route 404s).
- **"Not yours" is a 403, "doesn't exist" is a 404.** When an id belongs to someone else we return 403 and log `access.denied`. That makes the access-control demo easy to show. It does give away that the id exists, which we're fine with for this app.
- **Timezone "auto".** PHP syncs its clock with MySQL when it connects, so "2 hours ago" is right on any machine without touching config.
- **Rules that archive don't pay.** Points are for cleanup you do yourself, otherwise an "archive everything" rule would farm points.
- **Unsubscribe is recorded, not done.** We never render email HTML or follow links in mail, so we can't click a sender's real unsubscribe link. Siftly marks it, pays the points, and you finish it with the sender's link.
- **One import pipeline.** Demo sync, CSV, `.eml`, adding by hand and IMAP all go through `ImportService::ingest`: dedupe by `message_uid`, then rules, then the deal finder.
- **`.eml` and IMAP share a parser.** `EmlParser` reads raw email text and `ImapSource` hands it the same thing. HTML-only mail gets stripped to text.
- **The encryption key is generated, not shipped.** `storage/app.key` gets made on first use and is git-ignored. You can also set one in `config.local.php`.
- **Routing only reads the query string,** and each controller lists its actions and which HTTP method they take, so CSRF gets checked in one spot (the router) for every POST.
- **No Composer.** A 15-line autoloader in `src/bootstrap.php` maps `Siftly\X\Y` to `src/X/Y.php`.

## Look and feel

- **Light theme.** We started on a dark dusk look and switched to light: sun-bleached sand under a golden sky, dark brown text, sand colors for charts, and one teal accent for anything you can click (dark enough to pass 4.5:1 as text).
- **Grains are darker than real sand.** Pale sand vanishes on a light background, so the background grains, paw prints and monster colors are all a few shades darker.
- **Fonts:** Gloock for headings (sharp, carved serif) and Atkinson Hyperlegible for everything else (easy to read). Both self-hosted.
- **The sieve sits over the monster** in the inbox dock, so the whole archive animation happens on screen.
- **Short copy.** Labels are short nouns, no help text under fields, no greetings. Empty states are one line and flash messages just say what happened.
- **Badges are a list,** not a grid of identical cards. Reads faster.
- **Icons** are hand-written SVG paths in one sprite (`views/partials/icons.php`). No icon font or package.

## Motion

- **One ticker, few tweens.** `SandField` keeps grain data in typed arrays and GSAP only tweens a few shared values (`assemble`, `wind`, `turbulence`, `swirl`, `leak`, `breathe`). Physics2D only runs per grain for the short archive and dig-up bursts (150 grains max).
- **The monster** is an SVG path sampled into grain homes, with a faint solid body underneath so the face has something to sit on. A one-line `boot.js` in `<head>` lets CSS hide the plain version before the first paint, and if the sand never starts, CSS shows it after 2.5s anyway. The same paths (`MonsterShapes`) drive the plain SVG and the MorphSVG level-ups.
- **"Slump" easing** (CustomEase) for anything that settles like sand.
- **Archiving uses fetch with a form fallback.** If anything fails, the form just submits normally.
- **Drag on mouse, swipe on touch.** Mouse users can drag a row onto the monster, touch users swipe right (sideways only, so the page still scrolls).

## Little extras

1. **Weather.** Unread mail kicks up a sandstorm in the background. It calms down live as you archive, all the way to clear skies at inbox zero.
2. **Footprints.** Paw prints follow your mouse across the sand and fade.
3. **Sky.** The sky follows your own clock: dawn, day, golden hour, dusk, night.
4. **Dug-up deals.** Deals ending within 48 hours rise out of the sand, the rest stay put.
5. **Sand sneeze.** Every so often the monster sneezes grains off its body.
6. **Midnight flip.** The streak hourglass drains in real time and flips over at midnight.
