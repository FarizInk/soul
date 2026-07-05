# Soul × Twitch — Dark-first Visual Overhaul

**Date:** 2026-07-05
**Status:** Approved (pending implementation)
**Scope:** All web-app pages under `resources/js/` and `resources/css/`. Excludes `farizink.github.io/` (separate project).
**Mode:** Redesign — Overhaul (visual language replaced; information architecture and brand preserved).

---

## 1. Design Read

> Redesign-overhaul of **Soul**, a single-user personal CMS (Laravel 12 + Inertia v3 + Vue 3 + Tailwind v4 + shadcn-vue/Reka UI). Applying the **Twitch dark-first visual language** (Twitch Purple `#9146FF` on near-black, dense surfaces, Inter-family typography, energetic accents) to the existing sidebar shell and Inertia pages. **Not** replicating Twitch's streaming product features (stream player, chat panel, channel-points UI) — those do not map to a personal CMS. Only the visual language transfers.

### Dials
- `DESIGN_VARIANCE: 5-6` — daily app; structured, scannable density, not artsy chaos. Sidebar shell retained.
- `MOTION_INTENSITY: 4-5` — keep existing Lenis + View Transitions + hover-lift; add restrained Twitch accent motion (live-pulse, gold glow). Landing page may go cinematic (local 6-7).
- `VISUAL_DENSITY: 6-7` — Twitch-dense; mono + tabular figures for numbers in finance/stats.

### Confirmed decisions
| Decision | Call |
|---|---|
| Brand identity | Keep **Soul / Ghost / "Domain of Silence"**. Replace visual language only. |
| Layout & IA | Keep left-sidebar shell + page structure. Overhaul visual layer. No IA changes. |
| Theme | **Dark-only.** Drop light theme and the `.dark` class machinery entirely. |
| Fonts | Roobert is proprietary/unavailable → **Inter** (body) + **Inter Tight** (display) + **JetBrains Mono** (numbers/code). Self-hosted via `@fontsource-variable/*`. |
| Motion layer | Keep Lenis, View Transitions (`.tv-page`), `tv-card`. Add Twitch accents, all reduced-motion gated. |
| Dead code | Remove starter-kit leftovers as part of the overhaul. |
| Scope | All pages: landing, dashboard, notes, finance, tags, settings, auth, spotify, backups, api-keys, summarizer, temp-upload, file-share. |
| Commits | **No auto-commit.** Stop at each phase boundary for user review. |

---

## 2. Token Layer (dark-only, single layer)

Replace the dual `:root` / `.dark` system with a single dark token set. Remove the `.dark` class toggle, the no-flash inline script in `app.blade.php`, the `@class(['dark'])` blade logic, and `useAppearance.ts`. Map all tokens into Tailwind v4 `@theme` so utilities (`bg-primary`, `text-foreground`, `border-border`, …) resolve automatically.

### Tokens

| Token | Value | Usage |
|---|---|---|
| `--background` | `#0E0E10` | app canvas |
| `--card` | `#18181B` | surface-1: cards, sidebar bg |
| `--popover` | `#1F1F23` | surface-2: dialogs, input backgrounds |
| `--muted` | `#26262C` | surface-3: hover fills, pressed states |
| `--border` | `#2A2A2E` | hairline separators |
| `--input` | `#3A3A3D` | input outlines, focused edges |
| `--foreground` | `#EFEFF1` | primary ink |
| `--muted-foreground` | `#ADADB8` | metadata, timestamps, secondary labels |
| `--subdued` | `#7D7D88` | disabled / tertiary text |
| `--primary` | `#9146FF` | Twitch Purple: CTA, active nav, ring |
| `--primary-foreground` | `#FFFFFF` | text on primary |
| `--primary-hover` | `#A970FF` | hover on primary |
| `--primary-pressed` | `#772CE8` | active/pressed on primary |
| `--destructive` | `#EB0400` | destructive actions + live indicator |
| `--gold` | `#FFCA28` | channel-points: favorites, AI-summary accent, rewards |
| `--success` | `#00B173` | positive (hosting, online) |
| `--warning` | `#FFB000` | caution (slow-mode, timeout) |
| `--ring` | `#A970FF` | focus ring (fixes current blue `hsl(215 79% 51%)` inconsistency) |

### Migration of hand-rolled classes
The existing parallel layer of `s-*` / `themed-*` / `card-themed` / `card-dark` / `card-spotlight` / `text-themed-*` / `border-themed` / `bg-themed-*` utility classes (raw hex literals in `app.css`) is migrated to semantic utilities, then deleted. Single source of truth = the `@theme` tokens above.

---

## 3. Typography

| Role | Family | Notes |
|---|---|---|
| Display / headings | **Inter Tight** | Page titles, hero, stat numbers. Tighter, Roobert-like. |
| Body / UI / lists | **Inter** | 13-14px. Dense, chat-like legibility for notes/finance rows. |
| Mono / numbers | **JetBrains Mono** | Finance amounts, counts, timestamps, API keys, code. `tabular-nums` on stat/finance figures. |

- **Self-host** via npm: `@fontsource-variable/inter`, `@fontsource-variable/inter-tight`, `@fontsource-variable/jetbrains-mono`. Import in `app.ts`.
- **Remove** the Google Fonts `<link>` (Rubik) and the no-flash dark script from `resources/views/app.blade.php`.
- **Register** `--font-sans` (Inter), `--font-display` (Inter Tight), `--font-mono` (JetBrains Mono) in `@theme`.
- *Justification note:* Roobert is proprietary and unavailable. Inter is the brand-faithful choice because Twitch's own body face is Inter — a valid override of the "avoid Inter as default" rule.

---

## 4. Shape & Shadow System

- **Radius rule (one, locked):** cards `rounded-lg` (10px), buttons/inputs `rounded-md` (6px), chips/badges `rounded-full` (pill). Applied consistently.
- **Base radius scale:** `--radius-sm 4px`, `--radius-md 6px`, `--radius-lg 10px`, pill `9999px`.
- **Shadows (heavy/tinted-black, dark-native):**
  - `--shadow-card`: `0 1px 2px rgba(0,0,0,.50)`
  - `--shadow-elevated`: `0 4px 12px rgba(0,0,0,.60)` (hover-lift)
  - `--shadow-popover`: `0 8px 24px rgba(0,0,0,.70)` (dialogs/sheets)
- **Focus indicator:** 2px solid `#A970FF`, 2px offset.

---

## 5. Component Restyle (cva updates across `components/ui/*`)

- **Button** — `default`: `bg-primary` + `hover:bg-primary-hover` + `active:bg-primary-pressed`; label white **14px+ semibold** (AA requirement on purple). Add `active:translate-y-px` tactile feedback. `destructive`: live red `#EB0400`. `outline`: surface-2 + `--input` border. `ghost`: hover → surface-3. Sizes unchanged.
- **Badge** — pill. Add a `live` variant (red dot + optional pulse) for real-time states (Spotify SSE, active processes).
- **Card** — surface-1 bg, `--border` hairline, `rounded-lg`, retain `tv-card` hover-lift (shadow tuned to `--shadow-elevated`). Header pattern "12×12 square + lucide icon" re-skinned to purple-tinted (structure preserved — good IA).
- **Input** — surface-2 bg, `--input` border, focus ring purple. Label above input, helper below, error below (skill 4.6).
- **Sidebar nav (`AppSidebar.vue`)** — Twitch left-nav DNA: active item gets purple left-accent + surface-3 bg; inactive hover → surface-2. Section labels with colored dot retained. Collapsed rail + user-menu footer retained.
- **Dialog / Sheet** — surface-2 popover, `--shadow-popover`, `rounded-lg`.
- Fix the `hsl(var(--sidebar-border))` inconsistency in `ui/sidebar/index.ts`.

---

## 6. Page Treatments

- **Index (landing "Domain of Silence")** — full dark canvas, Ghost logo with faint purple glow, rotating tagline. The one place motion may go cinematic (local MOTION 6-7). Purple accent. Brand preserved.
- **Dashboard** — bento stat tiles, mono tabular numbers. **Gold** accent on positive balances / favorite counts; **red** on negatives. Admin "Quick Links" → Twitch-style tiles. Density peak.
- **Notes / Finance / Tags lists** — dense rows/cards, mono for amounts & dates, `tv-card` hover-lift, active filters purple, favorite indicator gold.
- **Note reader** — `.prose` reskinned for dark; AI Summary panel → **purple** left border (primary accent), replacing lime. Gold stays reserved for favorites/rewards only.
- **Auth (Login, Forgot, Reset, Confirm, 2FA, Verify)** — centered card on near-black canvas, Ghost logo, purple primary button. Already close to Twitch DNA.
- **Settings** — nested sidebar reskinned. **Remove theme tabs** (dark-only). Keep Performance mode toggle.
- **Spotify** — Spotify-green retained **only** for the Spotify brand connection-status; chrome stays Twitch purple. "Now playing" SSE indicator → red live-pulse (motivated motion).
- **file-share (public), summarizer, temp-upload, api-keys, backups** — standard app pages with Twitch chrome. Fix the missing `@/components/ui/page-header` import in `file-share/index.vue`.

---

## 7. Motion

**Retained:** Lenis smooth scroll (`useLenis.ts`), View Transitions (`.tv-page`), `tv-card` hover-lift (shadow tuned to elevated).

**Added (motivated only; all gated behind `prefers-reduced-motion` via existing `motionAllowed()`):**
- **Live-pulse** on the Spotify "now playing" SSE indicator (real-time signal).
- **Gold glow** (subtle) on favorite / AI-summary accents (reward signal).
- *(Optional)* **Active-nav slide** — purple bar slides to active sidebar item (state transition). Skip if it adds too much complexity.

---

## 8. Dead Code Cleanup

**Delete:**
- `resources/js/pages/Welcome.vue` (Laravel boilerplate)
- `resources/js/pages/Home.vue` — **verify first** that `Index.vue` supersedes it as the landing
- `resources/js/components/AppHeader.vue`, `NavMain.vue`, `NavUser.vue`, `NavFooter.vue`, `PlaceholderPattern.vue`, `AlertError.vue`
- `resources/js/layouts/app/AppHeaderLayout.vue`
- `resources/js/layouts/auth/AuthCardLayout.vue`, `AuthSplitLayout.vue`
- `resources/js/composables/useAppearance.ts` + the dark-class machinery in `app.blade.php`
- Stale `tailwind.config.js` reference in `components.json` (file does not exist)

**Fix:** the `page-header` import in `file-share/index.vue`.

---

## 9. Accessibility (pre-checked)

- `#EFEFF1` on `#0E0E10`: 18.1:1 (AAA).
- `#EFEFF1` on `#18181B`: 15.8:1 (AAA).
- `#ADADB8` on `#18181B`: 7.0:1 (AAA).
- White on `#9146FF`: 4.2:1 → AA for 14px+ bold. **Button labels are 14px+ semibold.**
- `#9146FF` on `#0E0E10`: 4.9:1 (AA).
- `#A970FF` focus on dark: 6.7:1 (AA).
- `#EB0400` LIVE on dark: 4.3:1 → **always paired with the "LIVE" word/icon, never color-only.**
- `#FFCA28` gold on `#18181B`: 11.2:1 (AAA).
- Touch targets 44×44px min; focus indicator 2px solid `#A970FF` offset 2px; full keyboard nav; all motion reduces to static under `prefers-reduced-motion`.

---

## 10. Implementation Phasing

Each phase is a review checkpoint. **No auto-commit** — pause for user review between phases.

1. **Foundation** — tokens in `app.css`, self-hosted fonts, `motion.css` tune, `app.blade.php` cleanup, remove dark-class machinery. (Substrate; should not visually break pages.)
2. **Shell + primitives** — `AppSidebar`, `AppSidebarLayout`, `AppSidebarHeader`, the 22 cva components in `components/ui/*`, `FlashMessage`. (App reads Twitch; pages inherit most styling via tokens automatically.)
3. **High-traffic pages** — Dashboard, Notes (index/show/create/edit), Finance, Tags. Unify raw `<input>` → shadcn `Input` where cheap.
4. **Remaining pages** — Settings (remove theme tabs), Auth, Spotify, backups, api-keys, summarizer, temp-upload, file-share, Index landing.
5. **Cleanup pass** — delete dead code (Section 8), verify no broken imports, final contrast audit, `npm run lint` + `npm run build`.

---

## 11. Out of Scope

- `farizink.github.io/` — separate Svelte frontend, explicitly excluded.
- Information architecture / route slugs / nav labels — unchanged.
- Backend logic, controllers, Actions, models — untouched.
- Filament admin panel (`/filament`) — separate theme, not part of this overhaul.
- Excalidraw sub-app (`resources/js/excalidraw/*`, `resources/views/excalidraw/*`) — has its own entry and tokens; excluded unless explicitly requested.
- Adding new features — visual overhaul only.
