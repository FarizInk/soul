# Soul × Cockpit — Page Layout & Card Overhaul

**Date:** 2026-07-06
**Status:** Approved (pending implementation)
**Scope:** Visual/layout overhaul of every web-app page — replaces the uniform "header + card grid" pattern with the **Cockpit** design language (bento command center + dense rows). Built on top of the Twitch dark-first tokens from the 2026-07-05 redesign (Plans 1-3, already committed on `feat/twitch-redesign`).
**Mode:** Redesign — Overhaul of layout & card language. Tokens, brand, IA, and backend logic are unchanged.

---

## 1. Design Read

> Overhaul of **Soul**'s page layouts and card language, which currently suffer from a uniformity tell: almost every page is "decorative header (purple icon-square + title + subtitle) → grid of identical cards with hover-lift." Direction chosen: **Cockpit** (Approach 1 — "Bento flagship + dense lists"), references Raycast / Vercel dashboard / Linear. Each page gets a layout tailored to its content type, killing the "every page looks the same" boredom. Tokens/colors/accents stay (Twitch, Plans 1-3); only **layout, page-level components, and card/row anatomy** change, plus a new command palette.

### Dials
- `DESIGN_VARIANCE: 6-7` — varied bento cells per page, asymmetric where content allows, but still structured (not chaotic). Dense-rows pages are more uniform (lists want regularity).
- `MOTION_INTENSITY: 4-5` — keep `tv-card` hover-lift on bento cells; add hover-fill + action slide-in on dense rows. Command palette gets standard dialog motion. All reduced-motion gated (existing `motionAllowed()`).
- `VISUAL_DENSITY: 7-8` — Cockpit-dense: tighter row rhythm (`py-2.5`), mono numbers, more units per screen. Note-show is the one quiet exception.

### Confirmed decisions
| Decision | Call |
|---|---|
| Tokens & accents | **Unchanged** — Twitch dark-first (Plans 1-3). No new accent, no token edits. |
| Brand & IA | Keep Soul / Ghost / sidebar shell / route slugs / nav labels. |
| Header pattern | **Removed** — the decorative "icon-square + title + subtitle" block is deleted on every page. |
| Cards | Replaced by two primitives: **bento cell** (varied spans) and **dense row** (hairline-divided). |
| Navigation | Keep left sidebar. **Add command palette (Cmd+K)** as Phase 5. |
| Fonts | Unchanged (Inter / Inter Tight / JetBrains Mono). |
| Commits | **No auto-commit.** Phase-boundary review checkpoints. |

---

## 2. Shared Design Language

Rules every page follows. These are the primitives the implementation builds.

### 2.1 Kill the decorative header
The per-page `<header>` block (12×12 purple icon square + title + subtitle) is deleted everywhere. Replacement:
- **Index/list pages** get a slim **toolbar row**: `[title] · [count]    [filters/sort]    [primary action]` — one row, functional, ~48px tall. Title is plain text (Inter Tight), no icon box. Example: `Notes · 42    [filter chips]    [+ New note]`.
- **Dashboard** has **no title row at all** — the bento grid is the page.
- **Detail / form / settings pages** get a slim text title or rely on the breadcrumb in the topbar.

### 2.2 Cards → cells & rows
Two layout primitives replace the uniform card:
- **Bento cell** — a content unit in a CSS grid with varied spans (`col-span-2`, `row-span-2`, wide strips, `1×1` chips). Surface = `bg-card` (#18181B) + `border-border` hairline + `rounded-lg`, retains `tv-card` hover-lift. **The variation in cell size is the visual interest.**
- **Dense row** — a single/two-line list unit separated from neighbors by `divide-y border-border` (hairlines, **not boxes**). Hover → `bg-muted` fill + action buttons slide in from the right (translate-x, reduced-motion → just appear).

The existing shadcn `Card` component stays available for **forms and dialogs** (where elevation communicates real hierarchy), but is no longer the default container on list/dashboard pages.

### 2.3 Density & numerals
- Row rhythm tightens to `py-2.5` (list) / `p-4` (bento chip) from the old `py-5`/`p-6`.
- All numeric figures use `font-mono tabular-nums` (already established in Plan 2/3). Bento stat numbers can go larger (Inter Tight display weight) since they're hero metrics.

### 2.4 Accent & motion (unchanged vocab)
- Purple primary, gold favorites, success/destructive signed numbers (Plans 1-3).
- `tv-card` hover-lift on bento cells; new `.tv-row` (hover-fill + action slide) for dense rows — added to `motion.css`, reduced-motion gated.
- No new accent colors. No infinite-loop animations.

---

## 3. Per-Page Treatment

| Page | Treatment |
|---|---|
| **Dashboard** *(flagship bento)* | Bento grid: hero **balance** tile (`col-span-2`, this-month income/expense + mini trend) → **stat chips** (notes total, favorite gold, public, tags) → **7-day activity** strip (bar chart, wide cell) → **storage ring** (circular progress + GB) → **quick-links** row (admin). No title row. |
| **Notes index** | Dense list. **Left filter rail** (collapsible): tag chips w/ counts, Favorites/Public/Private, sort. Main: rows `★ title … tags … date` + hover actions (edit/delete). Toolbar: `Notes · {count}    [New note]`. Kill card grid. |
| **Note show** | **Reading-quiet** — wide single column, prose forward, slim toolbar (back / tags / favorite / actions). AI Summary aside (purple border). Intentionally less dense than the rest. |
| **Finance index** | Slim **bento header strip** (income/expense/balance + sparkline) → dense **transaction table** `date │ description │ type │ amount(mono, colored)`. Inline create/edit modal retained. Kill card grid. |
| **Tags index** | Compact cell grid: `● {name} {count}` (small uniform cells are fine here — tags are uniform items). Hover → edit/delete. Toolbar: `Tags · {count}    [New tag]`. |
| **Tags show** | Two-column: notes-with-tag list (dense rows) + tag detail panel (color, slug, created). |
| **Notes / Finance / Tags create & edit** | Borderless sections (not big cards). Slim focused forms. Tiptap editor retained. |
| **Settings** (Profile, Password, TwoFactor, Appearance) | Nested sidebar kept; content as borderless card sections (slimmer). |
| **Auth** (Login, Forgot, Reset, Confirm, 2FA, Verify) | Centered card on near-black canvas (unchanged DNA); slimmer. |
| **Tools** (api-keys, backups, summarizer, temp-upload, spotify, file-share) | Consistent chrome; kill decorative header; mostly inherit tokens. `file-share` already fixed (Plan 2). |

Each page now has a **distinct** layout → eliminates the uniform-page boredom.

---

## 4. Command Palette (Cmd+K) — Phase 5

- **Trigger:** `Cmd+K` (macOS) / `Ctrl+K` (others). Global keydown listener mounted in `app.ts`.
- **UI:** centered modal (reka-ui `Dialog` + `Combobox` primitives, or `Command`-style), `bg-popover` (#1F1F23), search input on top, grouped results below, `shadow-popover`. Keyboard: ↑/↓ navigate, ↵ select, `Esc` close.
- **Groups:**
  - **Navigate** — Dashboard, Notes, Finance, Tags, API Keys, Backups, Spotify, Summarizer, Temp Upload, Settings (uses existing Wayfinder routes).
  - **Search notes** — by title; calls the existing notes search (verify the endpoint during implementation; the notes index already does debounced search).
  - **Quick actions** — New note, New transaction, New tag (deep-link to the create route).
- **Empty state:** recent pages / hint text. **Loading state:** skeleton rows.
- Built as `resources/js/components/CommandPalette.vue` + a tiny `useCommandPalette` composable for open/close + global keybind.

---

## 5. Motion additions

Added to `resources/css/motion.css` (reduced-motion gated):
- `.tv-row` — hover: `bg-muted` fill (transition background-color 0.15s) + child `.tv-row-actions` slides in (`opacity 0→1`, `translate-x-1→0`). Under `prefers-reduced-motion`: actions appear instantly, no fill transition.

No other motion changes.

---

## 6. Phasing (implementation)

Each phase is a review checkpoint. **No auto-commit.**

1. **Language primitives** — `.tv-row` motion; `BentoCell.vue` wrapper (optional helper); toolbar-row convention documented. Kill decorative `<header>` on a couple of pilot pages to validate the pattern.
2. **Dashboard flagship bento** — rebuild as the bento command center (the most complex page; establishes the language).
3. **List pages** — Notes index (filter rail + dense rows), Finance index (header strip + table), Tags index (compact cells).
4. **Detail + form + tools pages** — Note show (reading-quiet), create/edit forms (borderless), Settings, Auth, tools.
5. **Command palette** — Cmd+K global, navigate + note-search + quick actions.

---

## 7. Out of Scope

- Twitch tokens / colors / fonts / accents (done in Plans 1-3, unchanged).
- Backend logic, controllers, Actions, models, routes.
- Filament admin, Excalidraw sub-app, `farizink.github.io/`, Scribe docs.
- New product features (the palette navigates/searches existing pages; no new pages).
- Mobile-specific redesign beyond the existing responsive collapse (dense rows must still collapse cleanly on mobile — verified per page).

---

## 8. Accessibility

- Bento cells: semantic headings where a cell is a section; otherwise `aria-label` on icon-only cells.
- Dense rows: hover-revealed actions are also keyboard-focusable (actions visible on row `:focus-within`, not only `:hover`) — never hover-only.
- Command palette: full keyboard nav, `role="dialog"`, `aria-label`, focus trap, restore focus on close. Esc to dismiss.
- Contrast unchanged from Plans 1-3 (already AA/AAA on Twitch tokens).
- All new motion reduces to static under `prefers-reduced-motion`.
