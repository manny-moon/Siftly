-- ---------------------------------------------------------------------------
-- Siftly schema (15 tables) and fixed catalog data.
-- Safe to re-run: every table is dropped and recreated.
-- ---------------------------------------------------------------------------

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS siftly CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE siftly;

DROP TABLE IF EXISTS audit_log;
DROP TABLE IF EXISTS user_items;
DROP TABLE IF EXISTS shop_items;
DROP TABLE IF EXISTS user_achievements;
DROP TABLE IF EXISTS achievements;
DROP TABLE IF EXISTS xp_events;
DROP TABLE IF EXISTS monsters;
DROP TABLE IF EXISTS reminders;
DROP TABLE IF EXISTS deals;
DROP TABLE IF EXISTS rules;
DROP TABLE IF EXISTS emails;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS email_accounts;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- People who can log in. role decides who sees the admin page.
CREATE TABLE users (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name           VARCHAR(80)  NOT NULL,
    email          VARCHAR(190) NOT NULL,
    password_hash  VARCHAR(255) NOT NULL,
    role           ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    is_active      TINYINT(1)   NOT NULL DEFAULT 1,
    last_login_at  DATETIME     NULL,
    created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Every login try, used to slow down password guessing.
CREATE TABLE login_attempts (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email         VARCHAR(190) NOT NULL,
    ip_address    VARCHAR(45)  NOT NULL,
    succeeded     TINYINT(1)   NOT NULL DEFAULT 0,
    attempted_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_login_attempts_lookup (email, ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Where a user's mail comes from: the demo inbox, file imports, or IMAP.
-- secret_encrypted holds an AES-256-GCM encrypted app password, never plain text.
CREATE TABLE email_accounts (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id           INT UNSIGNED NOT NULL,
    provider          ENUM('demo', 'import', 'imap') NOT NULL,
    label             VARCHAR(80)  NOT NULL,
    imap_host         VARCHAR(190) NULL,
    imap_port         SMALLINT UNSIGNED NULL,
    imap_username     VARCHAR(190) NULL,
    secret_encrypted  TEXT         NULL,
    last_synced_at    DATETIME     NULL,
    created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_email_accounts_user (user_id),
    CONSTRAINT fk_email_accounts_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A user's own labels (Work, Travel...). color is a palette name, not raw CSS.
CREATE TABLE categories (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     INT UNSIGNED NOT NULL,
    name        VARCHAR(40)  NOT NULL,
    color       ENUM('dune', 'ochre', 'sienna', 'oasis', 'rose', 'stone') NOT NULL DEFAULT 'dune',
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_user_name (user_id, name),
    CONSTRAINT fk_categories_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The mail itself. body_text is plain text only: Siftly never renders email HTML.
-- (user_id, message_uid) is unique so importing the same message twice is a no-op.
CREATE TABLE emails (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id          INT UNSIGNED NOT NULL,
    account_id       INT UNSIGNED NULL,
    category_id      INT UNSIGNED NULL,
    message_uid      VARCHAR(190) NOT NULL,
    sender_name      VARCHAR(120) NOT NULL DEFAULT '',
    sender_email     VARCHAR(190) NOT NULL,
    subject          VARCHAR(255) NOT NULL DEFAULT '(no subject)',
    body_text        MEDIUMTEXT   NOT NULL,
    received_at      DATETIME     NOT NULL,
    is_read          TINYINT(1)   NOT NULL DEFAULT 0,
    is_archived      TINYINT(1)   NOT NULL DEFAULT 0,
    has_attachment   TINYINT(1)   NOT NULL DEFAULT 0,
    is_newsletter    TINYINT(1)   NOT NULL DEFAULT 0,
    is_receipt       TINYINT(1)   NOT NULL DEFAULT 0,
    is_deal          TINYINT(1)   NOT NULL DEFAULT 0,
    archived_at      DATETIME     NULL,
    unsubscribed_at  DATETIME     NULL,
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_emails_user_uid (user_id, message_uid),
    KEY idx_emails_inbox (user_id, is_archived, received_at),
    KEY idx_emails_sender (user_id, sender_email),
    CONSTRAINT fk_emails_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_emails_account FOREIGN KEY (account_id) REFERENCES email_accounts (id) ON DELETE SET NULL,
    CONSTRAINT fk_emails_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- "If the sender contains X, then do Y." Applied on import and on demand.
CREATE TABLE rules (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED NOT NULL,
    name            VARCHAR(80)  NOT NULL,
    match_field     ENUM('sender', 'subject', 'body') NOT NULL,
    match_operator  ENUM('contains', 'equals', 'starts_with', 'ends_with') NOT NULL DEFAULT 'contains',
    match_value     VARCHAR(190) NOT NULL,
    action          ENUM('categorize', 'archive', 'mark_read', 'mark_newsletter', 'mark_receipt') NOT NULL,
    category_id     INT UNSIGNED NULL,
    priority        SMALLINT UNSIGNED NOT NULL DEFAULT 100,
    is_active       TINYINT(1)   NOT NULL DEFAULT 1,
    times_applied   INT UNSIGNED NOT NULL DEFAULT 0,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_rules_user (user_id, is_active, priority),
    CONSTRAINT fk_rules_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_rules_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Offers found in mail (or added by hand). One deal per email at most.
CREATE TABLE deals (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED NOT NULL,
    email_id        INT UNSIGNED NULL,
    store           VARCHAR(120) NOT NULL,
    title           VARCHAR(190) NOT NULL,
    promo_code      VARCHAR(60)  NULL,
    discount_label  VARCHAR(60)  NULL,
    expires_at      DATETIME     NULL,
    status          ENUM('new', 'saved', 'used', 'dismissed') NOT NULL DEFAULT 'new',
    saved_at        DATETIME     NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_deals_user_email (user_id, email_id),
    KEY idx_deals_user_status (user_id, status, expires_at),
    CONSTRAINT fk_deals_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_deals_email FOREIGN KEY (email_id) REFERENCES emails (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Snoozes: the email hides from the inbox until remind_at, then comes back.
CREATE TABLE reminders (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     INT UNSIGNED NOT NULL,
    email_id    INT UNSIGNED NOT NULL,
    remind_at   DATETIME     NOT NULL,
    note        VARCHAR(190) NULL,
    is_done     TINYINT(1)   NOT NULL DEFAULT 0,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_reminders_user (user_id, is_done, remind_at),
    KEY idx_reminders_email (email_id, is_done),
    CONSTRAINT fk_reminders_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_reminders_email FOREIGN KEY (email_id) REFERENCES emails (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One sand monster per user. Its level comes from xp_events, not a stored number.
CREATE TABLE monsters (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     INT UNSIGNED NOT NULL,
    name        VARCHAR(40)  NOT NULL DEFAULT 'Dune',
    species     ENUM('dune', 'scarab', 'fennec') NOT NULL DEFAULT 'dune',
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_monsters_user (user_id),
    CONSTRAINT fk_monsters_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The points ledger. The unique keys are the rule "each email earns each reward once":
-- a second archive of the same email hits uq_xp_email and inserts nothing.
-- (MySQL lets many rows share a NULL, so rows without an email or deal never collide.)
CREATE TABLE xp_events (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     INT UNSIGNED NOT NULL,
    email_id    INT UNSIGNED NULL,
    deal_id     INT UNSIGNED NULL,
    kind        ENUM('archive', 'save_deal', 'unsubscribe', 'streak_bonus', 'adjust') NOT NULL,
    points      SMALLINT     NOT NULL,   -- negative only on 'adjust' rows (Demo panel lowering a level)
    bonus_day   DATE         NULL,   -- set only on streak_bonus rows: one bonus per user per day
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_xp_email (user_id, email_id, kind),
    UNIQUE KEY uq_xp_deal (user_id, deal_id, kind),
    UNIQUE KEY uq_xp_bonus (user_id, bonus_day),
    KEY idx_xp_user_time (user_id, created_at),
    CONSTRAINT fk_xp_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_xp_email FOREIGN KEY (email_id) REFERENCES emails (id) ON DELETE SET NULL,
    CONSTRAINT fk_xp_deal FOREIGN KEY (deal_id) REFERENCES deals (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Badges. metric + threshold say how each one is earned.
CREATE TABLE achievements (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code         VARCHAR(40)  NOT NULL,
    name         VARCHAR(60)  NOT NULL,
    description  VARCHAR(190) NOT NULL,
    metric       ENUM('archived', 'deals_saved', 'unsubscribed', 'streak', 'level') NOT NULL,
    threshold    INT UNSIGNED NOT NULL,
    sort_order   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_achievements_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_achievements (
    user_id         INT UNSIGNED NOT NULL,
    achievement_id  INT UNSIGNED NOT NULL,
    earned_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, achievement_id),
    CONSTRAINT fk_user_achievements_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_user_achievements_achievement FOREIGN KEY (achievement_id) REFERENCES achievements (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Things the monster can wear. style is the visual key the front end draws from.
CREATE TABLE shop_items (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code         VARCHAR(40)  NOT NULL,
    name         VARCHAR(60)  NOT NULL,
    slot         ENUM('hat', 'scarf', 'tint', 'charm') NOT NULL,
    price        SMALLINT UNSIGNED NOT NULL,
    description  VARCHAR(190) NOT NULL,
    style        VARCHAR(40)  NOT NULL,
    sort_order   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_shop_items_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Purchases. price_paid is stored so "spendable = total XP - spent" survives price changes.
CREATE TABLE user_items (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id       INT UNSIGNED NOT NULL,
    item_id       INT UNSIGNED NOT NULL,
    price_paid    SMALLINT UNSIGNED NOT NULL,
    is_equipped   TINYINT(1)   NOT NULL DEFAULT 0,
    purchased_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_user_items (user_id, item_id),
    CONSTRAINT fk_user_items_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_user_items_item FOREIGN KEY (item_id) REFERENCES shop_items (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- What happened, for the admin page: logins, admin edits, blocked access.
CREATE TABLE audit_log (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     INT UNSIGNED NULL,
    action      VARCHAR(60)  NOT NULL,
    details     VARCHAR(255) NOT NULL DEFAULT '',
    ip_address  VARCHAR(45)  NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_audit_time (created_at),
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Catalog: 8 achievements and 10 shop items
-- ---------------------------------------------------------------------------

INSERT INTO achievements (id, code, name, description, metric, threshold, sort_order) VALUES
(1, 'first_grain',   'First grain',          'Archive your first email.',                         'archived',     1,   1),
(2, 'seasoned',      'Seasoned sifter',      'Archive 25 emails.',                                'archived',     25,  2),
(3, 'dune_mover',    'Dune mover',           'Archive 100 emails. That is a lot of sand.',        'archived',     100, 3),
(4, 'treasure',      'Treasure hunter',      'Save 5 deals before they expire.',                  'deals_saved',  5,   4),
(5, 'quiet_please',  'Quiet, please',        'Unsubscribe from 3 newsletters.',                   'unsubscribed', 3,   5),
(6, 'three_suns',    'Three suns',           'Sift something 3 days in a row.',                   'streak',       3,   6),
(7, 'clear_week',    'A week of clear skies','Sift something 7 days in a row.',                   'streak',       7,   7),
(8, 'shapeshifter',  'Shapeshifter',         'Reach level 5 and watch your monster change form.', 'level',        5,   8);

INSERT INTO shop_items (id, code, name, slot, price, description, style, sort_order) VALUES
(1,  'straw_hat',     'Straw sun hat',     'hat',   60,  'Wide brim, zero regrets. Keeps the glare off.',           'straw',     1),
(2,  'palm_crown',    'Palm-frond crown',  'hat',   90,  'Woven at the oasis by someone with too much free time.',  'palm',      2),
(3,  'star_circlet',  'Star circlet',      'hat',   160, 'For monsters who have seen some things.',                  'star',      3),
(4,  'oasis_scarf',   'Oasis scarf',       'scarf', 50,  'Turquoise silk that flaps dramatically in the wind.',     'oasis',     4),
(5,  'ember_scarf',   'Ember scarf',       'scarf', 50,  'The color of the sky ten minutes after sunset.',          'ember',     5),
(6,  'rose_tint',     'Rose dune tint',    'tint',  80,  'Pink sand from the far side of the dunes.',               'rose',      6),
(7,  'black_tint',    'Black sand tint',   'tint',  100, 'Volcanic, glossy, a little mysterious.',                  'black',     7),
(8,  'gypsum_tint',   'White gypsum tint', 'tint',  90,  'Bright as noon. Bring sunglasses.',                       'gypsum',    8),
(9,  'glass_tint',    'Fulgurite tint',    'tint',  150, 'Sand that got hit by lightning and liked it.',            'glass',     9),
(10, 'scarab_charm',  'Scarab charm',      'charm', 70,  'A tiny beetle friend that rides along. Very loyal.',      'scarab',    10);
