---
name: Siftly
description: An inbox sieve in the afternoon sun; cleanup feeds a monster made of sand.
colors:
  ground: "oklch(0.948 0.03 80)"
  surface: "oklch(0.982 0.014 84)"
  raised: "oklch(0.935 0.028 78)"
  sunken: "oklch(0.885 0.036 74)"
  field: "oklch(0.995 0.006 85)"
  line: "oklch(0.55 0.05 60 / 0.24)"
  line-strong: "oklch(0.66 0.05 60)"
  ink: "oklch(0.25 0.04 45)"
  ink-2: "oklch(0.41 0.045 50)"
  ink-3: "oklch(0.5 0.045 55)"
  sand-1: "oklch(0.87 0.075 84)"
  sand-2: "oklch(0.77 0.125 74)"
  sand-3: "oklch(0.66 0.14 58)"
  sand-4: "oklch(0.54 0.135 44)"
  sand-ink: "oklch(0.47 0.11 52)"
  oasis: "oklch(0.5 0.1 195)"
  oasis-ink: "oklch(0.99 0.01 190)"
  danger: "oklch(0.52 0.17 30)"
typography:
  display:
    fontFamily: "Gloock, Georgia, serif"
    fontSize: "clamp(2.15rem, 1.6rem + 2.7vw, 3.75rem)"
    fontWeight: 400
    lineHeight: 1.12
    letterSpacing: "-0.01em"
  headline:
    fontFamily: "Gloock, Georgia, serif"
    fontSize: "clamp(1.75rem, 1.42rem + 1.6vw, 2.6rem)"
    fontWeight: 400
    lineHeight: 1.12
  title:
    fontFamily: "Gloock, Georgia, serif"
    fontSize: "clamp(1.18rem, 1.1rem + 0.4vw, 1.375rem)"
    fontWeight: 400
    lineHeight: 1.2
  body:
    fontFamily: "Atkinson Hyperlegible, Segoe UI, system-ui, sans-serif"
    fontSize: "clamp(1rem, 0.97rem + 0.15vw, 1.0625rem)"
    fontWeight: 400
    lineHeight: 1.55
  label:
    fontFamily: "Atkinson Hyperlegible, Segoe UI, system-ui, sans-serif"
    fontSize: "clamp(0.84rem, 0.82rem + 0.1vw, 0.9rem)"
    fontWeight: 700
    lineHeight: 1.3
rounded:
  sm: "6px"
  md: "10px"
spacing:
  "1": "4px"
  "2": "8px"
  "3": "12px"
  "4": "16px"
  "5": "24px"
  "6": "32px"
  "7": "48px"
  "8": "72px"
components:
  button-primary:
    backgroundColor: "{colors.oasis}"
    textColor: "{colors.oasis-ink}"
    rounded: "{rounded.sm}"
    padding: "0 16px"
    height: "44px"
  button:
    backgroundColor: "{colors.raised}"
    textColor: "{colors.ink}"
    rounded: "{rounded.sm}"
    padding: "0 16px"
    height: "44px"
  input:
    backgroundColor: "{colors.field}"
    textColor: "{colors.ink}"
    rounded: "{rounded.sm}"
    height: "44px"
  chip-selected:
    backgroundColor: "{colors.sand-2}"
    textColor: "{colors.ink}"
    rounded: "{rounded.sm}"
  panel:
    backgroundColor: "{colors.surface}"
    rounded: "{rounded.md}"
    padding: "24px"
---

# Design System: Siftly

## Overview

**Creative North Star: "The Sieve in the Afternoon Sun"**

A working inbox tool set in a desert in late afternoon light. Sun-bleached sand grounds under a golden sky, deep umber ink, data and highlights in sand tones, and one turquoise accent for anything you can act on. The world shows up in four places only: type, palette, the sieve over the monster, and the sand itself (ambient grains and the monster's body). Layout, navigation and controls are ordinary web controls.

Copy is short and plain. Labels and headings are nouns, buttons are a verb or a noun, empty states give one line, and nothing explains itself.

**Key Characteristics:**
- Light sand ground, never neutral gray or flat beige: a sky glow at the top, dunes on the horizon, drifting grains everywhere.
- Every neutral is tinted toward sand. Grains and the monster are a step darker than real sand so they read on the light ground.
- One accent (oasis) for primary actions, focus and selection.
- Gloock for headings and large numbers, Atkinson Hyperlegible for everything else.
- Motion is sand: grains, slumps, drifts. Every animation has a static equivalent.

## Colors

Restrained: tinted neutrals, a sand ramp for data, one sharp accent.

### Primary
- **Oasis** (`oasis`): primary buttons, links, focus rings, selection, archived-bars in charts. Deepened to teal so it holds 4.5:1 as text on sand. Text on it uses **Oasis Ink** (near white).

### Secondary
- **Sand ramp** (`sand-1`…`sand-4`): received-mail bars, selected chips, unread dots, prices, the sieve rim, and the monster's grains (lightest on top, darkest at the base). These are fills, not text.
- **Sand ink** (`sand-ink`): the one sand tone for text: prices, promo codes, deal tags, subject hover.

### Neutral
- **Ground** (`ground`): the page behind everything, under the sky gradient.
- **Surface** (`surface`): panels, lists, the top bar.
- **Raised** (`raised`): default buttons, tags, hover rows. **Sunken** (`sunken`): button hover, meter tracks.
- **Field** (`field`): input wells and the email body, the lightest surface.
- **Ink 1–3** (`ink`, `ink-2`, `ink-3`): body text, secondary text, timestamps. All pass 4.5:1 on `raised` (measured 7.4 and 5.0 for ink-2 and ink-3).
- **Danger** (`danger`): errors, overdue, destructive buttons (outlined, never filled).

### Named Rules
**The One Oasis Rule.** Turquoise means "you can do this" or "this has focus". It never decorates.

**The Tinted Neutral Rule.** No pure grays or blacks. Neutrals carry hue 40–60.

## Typography

**Display Font:** Gloock (Georgia fallback), self-hosted
**Body Font:** Atkinson Hyperlegible (Segoe UI / system-ui fallback), self-hosted
**Mono:** system monospace, for promo codes only

**Character:** a sharp, carved serif for headings and numerals against a highly legible humanist sans.

### Hierarchy
- **Display** (400, fluid 2.15–3.75rem, 1.12): the dashboard's date heading only.
- **Headline** (400, 1.75–2.6rem): page titles, email subject on its own page.
- **Title** (400, 1.18–1.375rem): panel titles, deal titles.
- **Body** (400, 1–1.0625rem, 1.55): text; max 68ch.
- **Label** (700, 0.84–0.9rem): buttons, field labels, nav.

### Named Rules
**The Gloock-for-Numbers Rule.** Counts that matter (today's numbers, streak, level, prices) are set in Gloock.

## Layout

Single centered column, max 1240px, 24px side padding (16px under 640px). The dashboard uses a 12-column grid that collapses to one column under 1080px. The inbox is list + sticky monster dock on the right; under 1080px the dock pins to the bottom of the viewport. Spacing follows the 4px-based scale in the frontmatter; more space above headings than below. Works from 360px with no horizontal scroll. Sign in and Create account are one centred card (max 26rem) over the full-screen drifting sand, with the wordmark above it and nothing else.

## Elevation & Depth

Mostly flat with tonal layering (`ground` → `surface`, `raised` for controls). One shadow, used only for things that float: toasts, the row being dragged, and the mobile dock (`0 12px 28px -14px` warm umber at 45%).

## Shapes

Small, consistent radii: 6px for controls, 10px for panels and lists. Pill shapes are not used. The sieve is the one curved silhouette: a shallow bowl with a sand rim and a fine mesh.

## Components

### Buttons
- **Shape:** 6px radius, 44px tall (all sizes).
- **Primary:** oasis fill, oasis-ink text.
- **Default:** raised fill, strong hairline border.
- **Ghost:** no fill until hover. **Danger:** danger outline and text.
- **Focus:** 2px oasis outline, 3px offset.

### Chips
- **Style:** surface fill, hairline border, label type. Selected: sand-2 fill with ink text. They are real checkboxes/radios underneath.

### Panels and lists
- Panels: surface, 1px line border, 10px radius, 24px padding. Lists inside panels use hairline dividers, never nested cards.

### Inputs
- Field well, strong hairline (3:1 against the field), 6px radius, 44px tall. Focus: oasis outline. Error: danger border plus a bold message linked by `aria-describedby`.

### Navigation
- Top bar on `surface` with the wordmark, text links (current page underlined in sand-2), the level chip and sign out. Under 860px the links become a horizontally scrolling row.

### The Sieve and the Monster (signature)
- The monster is drawn three ways: a static SVG (fallback), sand grains on canvas over a faint solid body, and a vector face and gear layer. With JavaScript on, the body and face stay hidden at first; grains pour up out of the ground a few at a time, bottom of the body first, the faint body fills in under them, and the face opens last. Level-ups hide the body, morph it while hidden, and bring it back once the grains settle, so no outline is ever drawn. Archiving breaks a row into grains that land on the sieve over the monster and fall through into it. Mood (calm, thrilled, worried) changes how the grains move, and is always stated in text with its reason. The level lives in the top bar chip, not under the monster.

## Copy

- **Labels are short nouns.** "Name", "Order", "Category", "Until". Never a label plus an instruction ("Order (1 runs first)", "Category (for file it)", "Name for this mailbox").
- **Headings name what's there,** not the job: "Mailboxes", "IMAP", "Import", not "Connect an inbox" or "Your mailboxes". Page titles match their button: "Add deal", not "Add a deal".
- **Buttons say the action in a word or two:** "Sign in", "Run rules", "Find deal", "Unarchive". No "Start sifting", "I'm new here", "Used it".
- **No help text under fields.** A rule people can't guess (password strength) is stated in the error message when they break it. The one exception is a fact the user needs before acting: the CSV columns, and that Gmail needs an app password.
- **No greetings or filler.** No "Welcome back", no "Morning, Dana", no "here you can…", no subtitles that explain the page.
- **Placeholders are examples,** never instructions: "Campus mail", "Reply by Friday", not "e.g. …" or "Pick a …".
- **"Sign in / Sign out"**, never "log in", "login" or "log out". "Email", not "Email address".
- **Every number is real.** No invented stats.

## Do's and Don'ts

### Do:
- **Do** keep every action available as a plain form button; drag and animation are extras.
- **Do** write one-line empty states and short flash messages that say what happened.
- **Do** honor `prefers-reduced-motion` with instant state changes and a still monster.

### Don't:
- **Don't** add help text under fields. Rules go in the error message; see Copy.
- **Don't** add subtitles that restate the heading, or eyebrow labels above headings.
- **Don't** put cards inside cards or icon tiles above headings.
- **Don't** use the accent for decoration or gradients on text.
- **Don't** let the light ground go flat: keep the sky glow, the dunes and the grains.

## Detector notes

`impeccable detect` on the signed-in pages (rendered HTML with the stylesheet) reports:
- **cramped-padding on `.table-wrap` and list items**: false positive. The table cells (12–16px) and list items (12px) carry the inset; the wrapper itself has none by design.
- **repeating-stripes-gradient (advisory)**: the sieve mesh. It's the product's one ornament and depicts a literal sieve, so it stays.
- The skip-link hover contrast finding was real and is fixed.
