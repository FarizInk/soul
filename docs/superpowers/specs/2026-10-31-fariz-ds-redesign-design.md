# Soul × Fariz DS — UI/UX Redesign

- **Date:** 2026-10-31
- **Status:** Approved design, pending spec review
- **Branch:** `feat/fariz-ds` (based on `chore/upgrade-deps`)
- **Supersedes:** the "quiet study" theme (fog palette + Fraunces), and the stale Stripe-derived `DESIGN.md`

## 1. Intent

Soul's web app should look and feel like it belongs to fariz.dev. That site's design system is "Fariz DS — Bento Grid Playful × Blackhole, flat edition", and its source of truth is `farizink.github.io/src/styles/`. While adopting it, fix the UX debt that has piled up across Soul's pages.

### Decisions made with the user

| Topic | Decision |
|---|---|
| Fidelity | **Visual is faithful to Fariz DS** (tokens, type, components, bento, motion). Navigation is **optimized for a work app**: a sidebar plus ⌘K, so moving between pages takes one click. fariz.dev's single floating menu button is not used on desktop. |
| Index (`/`) | **Content and structure stay the same. The visuals are restyled** into Fariz DS. |
| Excalidraw | **Reskin it and add it to nav.** It stays React; no port to Vue. |
| UX flows | **Flows may change.** Small forms (transaction, tag, API key) become modals or sheets. The note editor stays a full page. Old routes keep working as fallbacks. List pages get keyboard shortcuts. |
| Theme | **Dark is the default, plus Light and Auto**, the same as fariz.dev. |
| Implementation approach | **B:** a new `ds/` layer whose primary tokens are the Fariz DS tokens. A temporary bridge maps the old shadcn tokens onto them during migration. |
| Delivery | One PR into `main` per phase. Every phase must be shippable on its own. |

### Success criteria
- Every authenticated page, the auth pages, file-share, Index and Drawings use the Fariz DS tokens and `ds/` components. No hex values, gradients or `dark:` color variants remain in `resources/js` or `resources/css`. Brand logos are the only exception.
- There is one button system, one form system, one page-header pattern, one confirmation pattern and one list-row pattern.
- Every destructive action is confirmed through `ConfirmDialog`. No native `confirm()` and no unconfirmed deletes remain.
- `/finance/{id}` no longer crashes.
- Excalidraw can be reached from nav and from ⌘K.
- Keyboard-only use works everywhere: focus is visible, tab order is logical, Esc closes overlays, and every control has a label.
- The build, the SSR build, ESLint, Pint and Pest pass. vue-tsc shows no errors in `ds/` or in any touched file, and the total error count does not go above the baseline (78).

### Out of scope
- The Filament admin panel (`/filament`).
- The 16 Pest tests that were already failing before this work (`NoteApiTest`, `TagApiTest`, `RegistrationTest`). Fix them only where a phase touches that code.
- API, model and business-logic changes, except the minimal backend work listed in §6.

## 2. Foundation

### 2.1 Tokens
- **New `resources/css/fariz-tokens.css`.** Copy it verbatim from `farizink.github.io/src/styles/fariz-tokens.css` and add a header comment naming the source file, the date and the rule "sync by re-copying". Adapt only what Soul needs:
  - `@custom-variant dark` / `light` keyed on `data-theme`.
  - Canvas, card, sunken, raised, control and control-hover surfaces.
  - `ink`, `ink-muted`, `accent`, `accent-hover`, `accent-text`, `ink-on-accent`.
  - The "Event Horizon" tiles `deep`, `violet`, `lilac`, `lime` and `void`, with the `ink-on-dark` and `ink-on-bright` pairings.
  - `live`, `negative`, `focus-ring`.
  - Shadows `lift` and `pop`.
  - Radii `sm` 10, `md` 16, `lg` 24 and `pill`.
  - `--space-1..8`.
  - Durations, easings and type utilities. `@theme inline` exposes them as Tailwind classes (`bg-canvas`, `text-ink-muted`, `bg-tile-lime`, `duration-fast`, `ease-spring`, `text-label`, …).
- **New `resources/css/fariz-components.css`.** It contains:
  - The prose styles (`.fz-prose`): line-height 1.7, Space Grotesk headings, `accent-text` links whose underline disappears on hover, `accent-text` list markers, `mark` on lime, `pre` on void, blockquote as a filled control block, and a dotted `hr`.
  - Selection color, the 8px scrollbar, `.fz-*` motion helpers and the keyframes.
- **New `resources/css/bridge.css`, a temporary file.** It maps the old shadcn variables onto the new tokens so pages that are not migrated yet still look right. Examples:
  - `--background → --bg-canvas`
  - `--card → --bg-card`
  - `--primary → --accent`
  - `--muted → --bg-control`
  - `--border → transparent`
  - `--ring → --focus-ring`
  - `--destructive → --negative`
  - It is deleted in phase 7.
- **`app.css` import order:** `tailwindcss` → `fariz-tokens.css` → `fariz-components.css` → `bridge.css` → the few remaining app-level rules.
- **Removed:** `motion.css`, `.text-primary-gradient` and `.bg-primary-gradient`, `.perf-mode`, the `.tv-*` classes, and the alias tokens `channel-points`, `danger`, `gold`, `ruby`, `magenta` and `lemon`.

### 2.2 Rules (taken from Fariz DS and enforced)
- No borders. Surfaces are told apart by color steps only: canvas → card → control → raised; sunken is used for wells.
- The only drawn line is the focus ring: `outline: 2px solid var(--focus-ring); outline-offset: 2px`.
- No gradients, no raw hex and no Tailwind palette colors. No `dark:` variants for color, because the tokens switch per theme.
- At most one lime tile per screen.
- Text on tiles uses its paired ink. Deep, violet and void take `ink-on-dark`. Lilac and lime take `ink-on-bright`. Accent takes `ink-on-accent`.
- `shadow-lift` is used only on hover of clickable cards. `shadow-pop` is used only on floating layers: dropdowns, toasts, the bottom nav and scroll-to-top.
- Sections are separated by gaps, never by rules.

### 2.3 Typography
- **Fonts:** Space Grotesk (400–700) for display and sans, and IBM Plex Mono (400 and 500) for mono. Both are self-hosted through `@fontsource` packages and imported in `app.ts`.
- **Fonts removed:** Fraunces, Inter, Inter Tight and JetBrains Mono, together with their imports and packages.
- **Type scale (from Fariz DS):**
  - `text-display-xl` 64/64, 700, −0.03em (48px on mobile)
  - `text-display` 40/44 (32/36 on mobile)
  - `text-title` 22/28, 600
  - `text-body-lg` 18/28
  - `text-body` 16/24
  - `text-body-sm` 14/20, 500
  - `text-label`: mono 12/16, 500, 0.08em, UPPERCASE
  - `text-code`: mono 13/20
- **App density rules:**
  - List and table rows use `text-body-sm`.
  - Page titles use `text-display`; `text-display-xl` is only for Index and the Dashboard hero tile.
  - Every number, amount, date and count uses `tabular-nums` and, in rows, mono.

### 2.4 Motion
- **New `resources/js/lib/motion.ts`,** ported from `farizink.github.io/src/lib/components/ds/motion.ts`. It exports `DURATION`, `EASE` and `dur()`; `dur()` returns 0 under `prefers-reduced-motion`.
- **Durations:** instant 90 ms, fast 140 ms, base 200 ms, slow 240 ms; the stagger step is 35 ms. Nothing runs longer than 240 ms.
- **Exits** are faster than entrances: 140–160 ms with `ease-exit`.
- **Press feedback:** buttons scale to 0.96 with `ease-spring`, IconButton to 0.9 and cards to 0.985.
- **Hover:** one color step, or a 2px nudge. IconButtons tilt −6°.
- **Keyframes:** `fz-rise`, `fz-pop`, `fz-slide`, `fz-shake` (invalid fields) and `fz-shimmer` (skeletons).
- `animate-ping`, `animate-pulse` and `animate-bounce` are disabled. `animate-spin` is only for loaders.
- Under reduced motion, every animation and transition is cut to 1 ms.

### 2.5 Theme
- **Model:** dark is the default. `data-theme="light"` switches to light, and `system` follows the OS. The `.dark` class is mirrored onto `<html>` for third-party code (Excalidraw, Tiptap and anything that keys on `.dark`).
- **`useTheme` is rewritten.** It stores `localStorage.theme` as `dark | light | system`, watches the OS preference in `system` mode and updates `<meta name="theme-color">` (`#09070f` in dark, `#f0edf7` in light).
- **A pre-paint inline script** goes in `resources/views/app.blade.php` and in the Excalidraw Blade layout. It sets the theme before first paint, so there is no flash, including during SSR hydration.
- **ThemeSwitch** is a Segmented control with Dark, Light and Auto, using moon, sun and monitor icons.

## 3. Shell and navigation

### 3.1 `layouts/AppShell.vue` (replaces `FluidAppLayout.vue`)

**Desktop (`lg` and up)**
- **Floating sidebar:**
  - A `bg-card` `rounded-lg` panel inset 12px from the viewport edges, with no border.
  - **Expanded** (default) it is 240px wide with labels. **Collapsed** it is a 72px icon rail; each icon has a Reka Tooltip and an `aria-label`. The collapsed state is saved in `localStorage`.
- **Sidebar contents, from top to bottom:**
  1. The logo: the Soul ghost icon inside an accent square in the `.fz-mark` style, with the word "Soul".
  2. A search pill in the SearchField style that shows a `⌘K` hint and opens the CommandPalette.
  3. A **+ New** primary pill. It opens a DropdownMenu with Note, Transaction, Tag and Drawing. This is the only filled CTA in the shell.
  4. Nav groups, each with a mono UPPERCASE label:
     - **Workspace:** Dashboard, Notes, Drawings, Finance, Tags
     - **Tools:** Summarizer, Temp Upload, Spotify
     - **System:** Backups, API Keys
  5. A footer user card. It opens a DropdownMenu with Settings, ThemeSwitch and Logout; Logout asks for confirmation through `ConfirmDialog`. Below the card sits a small "Made with ♥ at Sidoarjo." The heart uses `text-negative` and tilts −6° on hover.
- **Nav item states:**
  - Active: `bg-control`, `text-ink` and `aria-current="page"`.
  - Hover: one color step plus a 2px nudge.
- **Content area:** there is no topbar. It is centered at `max-w-[1120px]` with `px-4 md:px-8 pt-10 pb-16`.
- **Width variants:** `narrow` (640px) for forms and settings, and `reader` (900px) for note detail.
- **Removed:** the `showMetaPanel` right rail and the hardcoded `xl:pr-72` gutter.

**Mobile (below `lg`)**
- **Compact header:** the logo and the current page title on the left, and a menu IconButton on the right. The button opens a fariz.dev-style **drawer**:
  - It floats 12px from the edges and is `min(360px, 100% − 24px)` wide, on `bg-raised` with `radius-lg`.
  - It holds the full nav groups, Settings, ThemeSwitch and Logout.
- **Bottom nav:** a floating pill (`bg-raised shadow-pop`, `radius-pill`) inset from the bottom edge and respecting the safe-area inset. It has 4 primary items (Dashboard, Notes, Finance, Tags) plus a center **+** button that opens the New menu as a sheet.

**`config/nav.ts`** stays the single source of truth for the groups above, the New menu items, the mobile primary items, palette items and settings sub-nav items. The sub-nav is moved here from `settings/Layout.vue`.

### 3.2 Global pieces
- **CommandPalette** (reskinned):
  - `bg-raised`, `max-w-2xl`, `rounded-lg`, with a pill search input.
  - Groups: Navigate, Create, Notes (a live search over the existing endpoint) and Preferences (toggle theme).
  - ↑↓ and Enter move and select; the selected item gets a background, not a ring. A footer lists the keyboard hints.
  - Opens with Ctrl/⌘+K and with the sidebar search pill.
- **ShortcutsDialog:** opened with `?`. It lists the global shortcuts and the shortcuts of the current page.
- **Toasts:** add the `vue-sonner` dependency. The toaster sits at top-center, is styled with the tokens and uses `aria-live`. Laravel flash messages (`success`, `error`, `info`) shared through Inertia are turned into toasts automatically. `FlashMessage.vue` is removed.
- **Navigation progress:** a thin accent bar at the very top, driven by the Inertia router `start` and `finish` events with a 150 ms delay so fast visits don't flicker.
- **ScrollToTop:** appears after scrolling 300px, at bottom-right above the bottom nav on mobile. It is a 44px `bg-raised` `shadow-pop` button that turns lime on hover.

### 3.3 `layouts/AuthLayout.vue`
A centered `bg-card` `radius-lg` card on canvas, `max-w-[420px]`, holding the logo mark, a `text-title` heading and a muted description. Every `auth/*` page uses it.

## 4. Component library: `resources/js/components/ds/`

All components follow these rules:
- They are built only from tokens.
- They have no borders, and focus is shown as the ring.
- They are exported from `ds/index.ts`.
- Overlay, menu and select behaviour comes from Reka UI primitives, reskinned with the tokens.

**Surfaces and layout**
- **`BentoCard`**
  - Props: `tone` (`surface|deep|violet|lilac|lime|accent|void`), `size` (`md|lg`), `href`, `as`.
  - Slots: `label` (mono UPPERCASE eyebrow), `title`, default, `footer`.
  - When it is clickable it lifts on hover (−2px plus `shadow-lift`) and scales to 0.985 when pressed.
  - Text ink pairs with the tone automatically (`ds/tones.ts`).
- **`BentoGrid`:** `grid auto-rows-[minmax(160px,auto)] grid-cols-2 md:grid-cols-4 gap-3 md:gap-4`. Children declare their span; spans of 3 or 4 become full width on mobile. Tiles stagger-rise on mount.
- **`PageHeader`**
  - Props: `title`, `highlight` (a word shown in `accent-text`), `subtitle`, `breadcrumbs` (an array of `{label, href}` rendered as Inertia `Link`s in mono `text-label`), and `icon` with `tone`.
  - Slot: `actions`, right-aligned on desktop and wrapping below the title on mobile.
- **`Section`:** a `section-title` heading with an optional `actions` slot, used to separate blocks within a page.

**Actions**
- **`Button`**
  - Props: `variant` (`primary|secondary|ghost|danger`), `size` (`sm` = `h-9 px-4`, `md` = `h-11 px-6`), `iconLeft`, `iconRight` (which nudges on hover), `loading` (spinner, `aria-busy`, disabled) and `as-child` for Inertia `Link`.
  - This is the only button system. Links never wrap buttons.
- **`IconButton`:** 44px (`sm` 36px), round, `bg-control`. The `label` prop is required and becomes the `aria-label` and the tooltip. It tilts −6° on hover and goes to `bg-tile-violet` with `text-ink-on-dark`.
- **`CopyChip`:** copies a value. The success state is `live` green with a check icon and "Copied!" for 1.6 s, announced through `aria-live`.

**Data display**
- **`Tag`:** an `h-7` mono pill on `bg-sunken`. Options: `dot`, `tone` (a tag color taken from the tile tones) and `removable` (an × button with a label).
- **`FilterTabs`:** `h-10` pills on `bg-control`. The selected tab inverts to `bg-ink text-card` and has `aria-selected`. Each tab can carry a count bubble.
- **`Segmented`:** a pill track used for binary or ternary choices such as Income/Expense and the theme.
- **`SearchField`:** a pill with a visible or `sr-only` label, a left icon, a clear button (labelled), a `kbd` hint and a `pending` spinner.
- **`StatTile`:** a 32px bold tabular value, a label, and a mono delta (▲ in `text-live`, ▼ in `text-negative`). Optional tone.
- **`ListRow`:** the shared row pattern for finance, tags, backups, API keys and temp uploads.
  - Slots: `leading` (a 44px tile-tone icon square), `title`, `meta` (mono line), `trailing` (amount or status) and `actions`.
  - The whole row is clickable when `href` or `@select` is set. Actions sit in an **always-visible** `⋯` IconButton menu, never reveal-on-hover.
  - Row: `rounded-lg bg-card p-4`, with `bg-control` on hover.
- **`Pagination`:** windowed (`1 … 4 5 6 … 20`) with 36px mono circles, Prev and Next, and `aria-current`. It uses Inertia `Link`s with `preserveScroll`.
- **`EmptyState`:** an optional large `code` in `accent-text`, a title, muted text (max 420px) and up to 2 actions.
- **`Skeleton` and `SkeletonList`:** shimmer bars in `bg-control`.

**Overlays**
- **`Modal`:** a Reka Dialog.
  - On desktop: `bg-raised`, `radius-lg`, `p-8`, `min(480px, 100%)` by default with a `size` prop, a pop-in animation, and a blurred overlay (`var(--overlay)`, 8px).
  - Below `md` it renders as a **bottom sheet** that slides up, has a drag-handle affordance and respects the safe area.
  - It traps focus, closes on Esc, and returns focus to the trigger.
- **`ConfirmDialog` and `useConfirm()`**
  - `await confirm({ title, body, confirmLabel, tone: 'danger' })` resolves to `true` or `false`.
  - Destructive confirms name the item. High-risk actions (backup restore, deleting the account) take a `typeToConfirm` string.
  - It replaces every native `confirm()` and every unconfirmed delete.
- **`DropdownMenu`, `Tooltip` and `Popover`:** reskinned Reka primitives on `bg-raised` with `shadow-pop` and `radius-md`.

**Forms**
- **`Field`:** wraps one control. It generates matching `id`/`for`, connects the hint and error through `aria-describedby`, sets `aria-invalid`, and runs `fz-shake` once when an error appears.
- **Controls:** `TextInput`, `Textarea`, `Select` (Reka), `MultiSelect` (lilac chips), `Switch` (46×28), `Checkbox` (7px radius), `RadioCards`, `FileDrop` (52px accent disc, drag and drop, keyboard-operable) and `MoneyInput` (IDR formatting, tabular, emits a number).
- **Control styling:** flat `bg-control` wells, `min-h-12`, `radius-md`; the font is 16px below 640px so iOS does not zoom.
- **`FormActions`:** a bar placed after the fields, with Cancel (ghost, left) and Submit (primary, right, with `loading`). `useSubmitShortcut()` binds Ctrl/⌘+Enter.

**Composables:** `useConfirm`, `useShortcuts` (registers page shortcuts, ignores keystrokes while an input has focus, and feeds the ShortcutsDialog), `useTheme`, `useListNavigation` (j/k/Enter over a list) and `useModalRoute`, described next.

**`useModalRoute`**
Finance, tag and API-key create/edit open as modals on their list page. The open modal is reflected in the URL query (`?new=1`, `?edit=<id>`), so the browser Back button closes it and a reload restores it. The old routes (`/finance/create`, `/finance/{id}/edit`, `/finance/{id}`, `/tags/create`, `/tags/{id}/edit`) redirect to the matching query on the index route.

**Kept but reskinned:** `TiptapEditor` (toolbar of 34px tools on `bg-card`, content styled with `.fz-prose`) and `NoteCard` (rebuilt on `BentoCard`).

**Deleted:**
- Components: `DataList`, `DataRow`, `AppLogo`, `AppLogoIcon`, `BentoCell`, the old `PageHeader` and `EmptyState`, `PerformanceModeToggle`, `FlashMessage`, `ResponsiveSidebar`, `MobileBottomNav` and `FluidAppLayout`.
- Unused `ui/` modules: avatar, breadcrumb, collapsible, navigation-menu, sheet and skeleton, together with any remaining `ui/` module that `ds/` makes redundant.

## 5. Pages

Every page uses `AppShell` (or `AuthLayout`), `PageHeader` and `ds/` components. Every list page has a skeleton state while it reloads, an `EmptyState` for each filter, and windowed pagination.

### 5.1 Index (`/`)
- **Unchanged:** the content, the structure, the copy, the rotating sentences and the existing `v-if="stats"` section.
- **Restyled:** the hero uses `text-display-xl` Space Grotesk with the rotating phrase in `accent-text`, plus mono labels, token surfaces and Fariz DS motion. The rotation respects reduced motion.

### 5.2 Dashboard
- The dense grid of everything becomes a focused bento:
  - Row 1: an `accent` 2×2 greeting tile (greeting, date in mono, quick actions "New note" and "Add transaction"), next to a this-month Balance `StatTile` and Income/Expense deltas.
  - Next: recent notes (3 `NoteCard`s, linked), a 7-day notes activity bar chart (token colors), storage use, active API keys, and **one** lime tile linking to Drawings.
- A real `h1` through `PageHeader`.
- The hide-amounts toggle becomes an eye `IconButton` in the header actions. Its state is still saved in `localStorage`.

### 5.3 Notes
- **index**
  - `SearchField`, then `FilterTabs` with All / Public / Private / Favorites, mapped to the existing `is_public` and `is_favorite` filters. No new trash view is added; soft-deleted notes stay out of scope.
  - A **Filter** Popover holds the tag filter and the sort, and its trigger shows how many filters are active. Each active filter appears as a removable `Tag` chip.
  - Pinned notes keep their own "Pinned" `Section` above "All notes", the same as today.
  - A grid of `NoteCard`s (1/2/3 columns): a "● PINNED" eyebrow, a favorite star, the title, a 3-line excerpt, dotted tags, and a mono footer with the date and file count.
  - **Shortcuts:** `/` search, `n` new, `j/k` move, `Enter` open, `p` pin, `f` favorite, `x` delete (with confirm), `?` help.
- **show**
  - A `reader`-width layout with a compact sticky header: back, title, and the actions Edit, Pin, Favorite and Public toggle, plus a `⋯` menu with Delete through confirm.
  - The body is rendered with `.fz-prose`.
  - The link summary and summarize status appear on a `void` card with a live dot while processing, and a Regenerate action.
- **create / edit**
  - One shared `NoteForm` component.
  - Desktop: the editor in the main column and a meta column on the right (tags `MultiSelect`, Public `Switch`, files `FileDrop` plus existing files). Mobile: the meta block moves below the editor.
  - An "Unsaved changes" indicator, a guard on navigating away with unsaved changes (through `ConfirmDialog`), and Ctrl/⌘+Enter to save.

### 5.4 Finance
- **index**
  - Three `StatTile`s: Income ▲, Expense ▼, and Balance on the `violet` tone (`surface` with ▼ when it is negative). They show 1 column on mobile and 3 from `sm` up.
  - `SearchField`, `FilterTabs` (All / Income / Expense) and a month filter.
  - **Transactions are grouped by day.** Each group has a header with the date and the day's subtotal in mono.
  - Rows are `ListRow`s:
    - Income: a lilac square with ArrowUpRight.
    - Expense: a deep square with ArrowDownRight.
    - Meta: the description, plus tags in mono.
    - Trailing: the amount, `+` in `text-live` or `−` in `text-negative`.
  - Clicking a row opens the **edit modal**. The `⋯` menu holds Edit and Delete (through confirm).
  - **Create modal** (from the `+` action, the New menu or `n`): a Segmented Income/Expense control, `MoneyInput`, a date, a description and tags. It has `FormActions`; inside the edit modal, Delete sits to the left of the actions.
- **Routes:** `/finance/create`, `/finance/{id}/edit` and `/finance/{id}` redirect to `/finance?new=1` or `/finance?edit={id}`. This fixes the `finance/show` crash.

### 5.5 Tags
- **index:** a grid of tag cards showing the color swatch (tile tone), the name and the item count. Create and edit happen in a modal through `useModalRoute`. The color picker offers only the tile tones; no hex values.
- **show:**
  - A `PageHeader` with the tag color, then a bento summary with the notes count and the transactions count. This replaces the old meta panel.
  - Below that, the related items with `FilterTabs` by type.
  - Edit opens the modal; Delete goes through confirm.

### 5.6 Drawings (Excalidraw, React)
- `excalidraw-app.css` and `theme-vars.css` are rebuilt on `fariz-tokens.css`, imported into the Excalidraw entry, replacing the off-brand purple HSL.
- **List:** a grid of cards showing the thumbnail, title, a public/private `Tag`, and the updated date in mono.
- **Editor chrome** (title, save status, buttons) and the **public viewer** use the same tokens.
- Excalidraw's own theme follows the Soul theme (`.dark` or `data-theme`).
- Added to nav (Workspace group), to the New menu and to ⌘K.

### 5.7 Tools
- **Summarizer:** a large URL `Field` and a primary action. The result appears in a prose card with source metadata. A recent-history list is shown only if the data is already available; no new backend work for it.
- **Temp Upload:** a large `FileDrop`, then a list of uploads as `ListRow`s, each with a `CopyChip` for the shortlink, the remaining time until expiry in mono, and Delete through confirm.
- **Spotify:** a connection status card, a `NowPlaying`-style `void` tile and the playlist generator. Spotify green appears only on the brand logo.
- **File share (`/files/{code}`):** a standalone fariz.dev-style page with a file card (name, size, expiry) and a Download button, an `EmptyState` when the file has expired or is missing, and a `<Head>` title.

### 5.8 System
- **Backups:** `FilterTabs` with two views:
  - *Backups*: a `ListRow` list with Download, Restore (`ConfirmDialog` with `typeToConfirm` set to the backup name) and Delete (confirm).
  - *Schedule*: the auto-backup settings as an inline form, no longer inside a dialog.
- **API Keys:**
  - A `ListRow` list and a create modal.
  - A newly created key is shown **once** on a lime card with a `CopyChip` and a warning that it won't be shown again.
  - Revoke goes through confirm.
- **Settings:** a nested layout with horizontal `FilterTabs` and icons (Profile, Password, Two-Factor, Appearance), at `narrow` width.
  - Appearance: `RadioCards` for Dark, Light and Auto.
  - Profile: the delete-account flow goes through `ConfirmDialog` with password entry.
- **Auth** (Login, TwoFactorChallenge, ConfirmPassword, VerifyEmail): `AuthLayout`, with `Field` and `Button` in their loading state.

## 6. Backend changes (minimal)
- **Redirect routes** for finance create, edit and show, and for tags create and edit, pointing to the index routes with `?new=1` or `?edit={id}`.
- **Index controllers expose the data each modal needs** when the query is present. For example, the transaction to edit is fetched through the existing `show` JSON action, or passed as a lazy Inertia prop. The choice is made in the plan, and existing actions are reused.
- **Tags:** add item counts to the tag list and tag show props if they are not already there.
- **Cleanup:** remove the legacy `Home` render in `routes/web.php`.
- **Inertia shared props:** make sure `flash` (`success`, `error`, `info`) is shared so it can be turned into toasts.
- **Frontend routing:** after any route change, regenerate Wayfinder.

## 7. Delivery phases

Each phase is its own PR into `main` and must be shippable alone: pages that are not migrated yet keep working through `bridge.css`.

0. **Dependency upgrade:** `chore/upgrade-deps`, already committed and pushed. It must be merged first.
1. **Foundation:** tokens, components CSS, bridge, fonts, motion, theme and the pre-paint script.
2. **Components and shell:** `ds/` library, composables, `AppShell` (sidebar, mobile header, drawer, bottom nav), CommandPalette, ShortcutsDialog, toasts, progress bar, ScrollToTop and `AuthLayout`. Every page is switched to `AppShell`.
3. **Notes and Dashboard.**
4. **Finance and Tags:** modal flows, `useModalRoute`, redirects, `ListRow` and Pagination.
5. **Tools, System, Settings, Auth, File share and Index.**
6. **Drawings:** the Excalidraw reskin and its nav entry.
7. **Cleanup:**
   - Delete `bridge.css`, dead components and unused `ui/` modules.
   - Rewrite `DESIGN.md` for Fariz DS in Soul.
   - Update `CLAUDE.md`, `AGENTS.md` and `ARCHITECTURE.md` where they describe the frontend.
   - Run a final check that no hex, gradient or `dark:` color usage remains.

## 8. Verification (per phase)
- **Pest:**
  - A feature test for every backend change: redirects, new props and shared flash.
  - Inertia render tests (`assertInertia(fn ($page) => $page->component(...))`) for every page the phase touches.
- **Build and lint:**
  - `npm run build` and `npm run build:ssr` pass.
  - ESLint reports 0 errors.
  - Pint passes.
  - vue-tsc shows no errors in `ds/` or in touched files, and the total does not go above 78.
- **Visual:** run the app and screenshot every changed page in dark and in light, at 375px and at 1280px. Compare them against fariz.dev for token fidelity.
- **Accessibility:**
  - A keyboard-only pass on every changed page: tab order, visible focus, Esc closes overlays, focus returns to the trigger.
  - Every control has an accessible name.
  - Toggles expose `aria-pressed` or `aria-selected`.
  - Toasts are announced.
- **Phase 7 greps:** these must all come back empty, outside brand-logo files:
  - `#[0-9a-fA-F]{3,6}` in `resources/js` and `resources/css`, excluding `fariz-tokens.css`
  - `gradient`
  - `dark:(bg|text|border)-`

## 9. Risks and mitigations
- **The bridge hides problems on pages that are not migrated yet.** Mitigation: it is time-boxed and deleted in phase 7, and the greps above verify the cleanup.
- **The reka-ui and lucide chunk consolidation** that fixed the prod 502 on `/backups` has to survive. Mitigation: `manualChunks` keeps `@lucide/vue` and `reka-ui` grouped, and the build output is checked in every phase.
- **Excalidraw CSS can leak** between Soul tokens and Excalidraw's internals. Mitigation: token overrides are scoped to the `.excalidraw-app` wrapper.
- **SSR flash of the wrong theme.** Mitigation: the pre-paint script runs before CSS and hydration, and the dark default matches the server-rendered output.
- **Modal routes and Back-button behaviour.** Mitigation: `useModalRoute` uses query params together with Inertia `preserveState`, and is tested by hand in phase 4.
