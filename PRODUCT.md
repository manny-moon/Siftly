# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Stack

Plain PHP 8.x with no framework, MySQL/MariaDB through PDO, HTML, CSS and vanilla JavaScript, plus vendored GSAP. No Composer, npm or build step at runtime. Runs from a subfolder of a local XAMPP-style server (`http://localhost/siftly/`) without `mod_rewrite`. Set by the CIS 291 project brief.

## Users

Primarily students and young professionals whose inboxes fill with promotions, newsletters and receipts, and who want the good deals without the clutter. Siftly should also make sense to anyone with a messy inbox. A second audience is the CIS 291 instructor: they install the app from a ZIP, sign in as the admin or register their own account, and grade it against the rubric while the two student authors demo it live and explain the code.

## Product Purpose

Siftly is an email companion. It sorts a user's inbox with categories and custom rules, finds deals and promo codes before they expire, shows daily and weekly summaries with recommendations, and makes cleanup rewarding: archiving, saving deals and unsubscribing earn points for a pet sand monster that grows and changes form. Success means the user's inbox gets smaller and calmer, and the instructor can install, sign in and see every rubric area working.

## Positioning

The inbox is a sieve. Junk falls through as grains of sand and what's worth keeping stays. The pet is made of the same sand the user sifts out, so every cleanup action visibly feeds it. Few email tools turn the act of deleting into something you watch and feel.

## Operating Context

- Users connect an inbox (demo data by default, CSV or `.eml` import, or IMAP with a Gmail app password), then filter by attachments, deals, newsletters, receipts, unread, sender and date.
- Daily ritual: open the dashboard, see what came in and what's due, archive or snooze, check the monster.
- Admins manage users from an admin page.
- Demo setting: a live classroom presentation on a laptop, plus the instructor's own local install.

## Capabilities and Constraints

- Login and sessions with user and admin roles; register, logout, admin user CRUD.
- Inbox with filters, email detail, add/edit/delete/archive, CSV and `.eml` import, categories, custom rules with an engine, deal detector with promo codes and expiry, snooze reminders, stats.
- Points: archive 5, save a deal 8, unsubscribe 15, each once per email. Level is `floor(total_xp / 100) + 1`. Spendable points are total XP minus shop spending. 8 achievements, 10 shop items.
- Email content is shown as plain text only, never rendered HTML.
- No network needed on the instructor's machine. Everything is self-hosted.
- Code must be readable and explainable by a student.
- OAuth is out of scope.

## Brand Commitments

- Name: Siftly.
- Metaphor: sifting sand. A golden-hour desert world; the pet is a sand creature (forms: dune, scarab, fennec).
- Voice: cheeky and playful. The monster has opinions and the copy jokes, but it stays plain and specific about what happened and what to do next. No lorem ipsum.
- Explicitly not: a flat beige app (the light theme is sand with a sky, dunes and grains, never a plain cream page), Inter, purple-to-blue gradients, the indigo-on-cream look of the original mockup.

## Evidence on Hand

- One seeded account, the admin. Sample mail is loaded per account from the Demo panel. All fictional, all `.test` domains.
- No real customers, testimonials, metrics or press exist. Do not invent any.

## Product Principles

1. Correctness and security before spectacle. A broken login costs more than a missing animation.
2. Every action has a plain path. Animation and drag gestures are extras on top of a button that always works.
3. Cleanup should feel like a reward, not a chore.
4. Explainable over clever. If a student can't walk through it in a demo, simplify it.

## Accessibility & Inclusion

WCAG AA contrast (4.5:1 text), visible focus, 44px targets, full keyboard use, semantic HTML, works from 360px wide. Canvases are decorative and `aria-hidden`; monster mood and level are always stated in text. `prefers-reduced-motion` gets instant state changes and a still monster.
