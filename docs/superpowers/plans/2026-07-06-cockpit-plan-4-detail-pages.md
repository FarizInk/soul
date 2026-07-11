# Cockpit Overhaul — Plan 4: Note Show Polish + Decorative-Header Sweep

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Finish the Cockpit page language on the detail/form/tools pages: (1) narrow Note show into a centered reading column + destructive cleanup; (2) sweep every remaining decorative icon-square header off the form/tools pages, replacing each with the `PageToolbar` primitive.

**Architecture:** Plan 4 of the Cockpit overhaul (spec Phase 4). Note show is already reading-quiet (prose-forward, no card box) — it just gets a narrower reading column (`max-w-3xl`) and a `red → destructive` cleanup. The 12 form/tools/detail pages still carry the decorative `<header>` (icon-square + big title + subtitle) that was recolored purple in Plans 1-3 but never removed — this plan replaces each with `PageToolbar`, killing the last uniform-header tell. Form bodies (Cards) are kept as-is — header-kill is the boredom fix; borderless-forms are a possible later refinement.

**Tech Stack:** Vue 3 `<script setup>`, Inertia v3, Tailwind v4 (Twitch tokens), lucide-vue-next.

**Scope guardrails:** no auto-commit; don't touch `farizink.github.io/`, `app/Filament/`, `resources/js/excalidraw/`, backend PHP. Verification = `npm run build` + `npx eslint <changed files>` (exit 0). No Vue unit tests.

---

## File Structure (this plan)

**Modify:**
- `resources/js/pages/notes/show.vue` — wrap content in a `max-w-3xl` reading column; delete button `red → destructive`.
- 12 pages — decorative `<header>` → `PageToolbar` (header sweep):
  - Forms/detail: `notes/create.vue`, `notes/edit.vue`, `finance/create.vue`, `finance/edit.vue`, `tags/create.vue`, `tags/edit.vue`, `tags/show.vue`
  - Tools: `api-keys/index.vue`, `backups/index.vue`, `summarizer/index.vue`, `temp-upload/index.vue`, `Spotify.vue`

**Reused (no change):** `resources/js/components/PageToolbar.vue` (from Plan 2).

---

## Task 1: Note show — reading column + destructive cleanup

**Files:**
- Modify: `resources/js/pages/notes/show.vue`

- [ ] **Step 1: Wrap the page content in a centered reading column**

The page content (top-bar + hero + body + footer) currently fills the shell's `max-w-6xl`. For reading, narrow it. Add a wrapper `<div class="mx-auto max-w-3xl">` immediately inside `<AppLayout>` and close it immediately before `</AppLayout>`.

Edit — old:
```
    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Top bar: back + actions -->
```
new:
```
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto max-w-3xl">
        <!-- Top bar: back + actions -->
```

Edit — old:
```
        </footer>
    </AppLayout>
</template>
```
new:
```
        </footer>
        </div>
    </AppLayout>
</template>
```

(The inner content's indentation will be one level off after wrapping — run `npm run lint` at the end; eslint `--fix` + prettier reformat it automatically. Functionality is unaffected.)

- [ ] **Step 2: Delete button → destructive**

Edit — old:
```
                    class="text-red-400 hover:bg-red-500/10 hover:text-red-300"
                    @click="deleteNote"
```
new:
```
                    class="text-destructive hover:bg-destructive/10"
                    @click="deleteNote"
```

- [ ] **Step 3: Lint + build**

```bash
npx eslint resources/js/pages/notes/show.vue --fix; echo "exit: $?"
npm run build 2>&1 | tail -2
```
Expected: eslint exit 0 (the `--fix` reformats the wrapper indentation); build succeeds.

- [ ] **Step 4: Stage (no commit)**

```bash
git add resources/js/pages/notes/show.vue
```
Pause for review.

---

## Task 2: Decorative-header → `PageToolbar` sweep (12 pages)

**Files (modify each — header block only):**
- Forms/detail: `notes/create.vue`, `notes/edit.vue`, `finance/create.vue`, `finance/edit.vue`, `tags/create.vue`, `tags/edit.vue`, `tags/show.vue`
- Tools: `api-keys/index.vue`, `backups/index.vue`, `summarizer/index.vue`, `temp-upload/index.vue`, `Spotify.vue`

- [ ] **Step 1: Apply the header-replacement rule to each page**

For each of the 12 files, find the decorative `<header>` block — it looks like this (icon varies):

```vue
<header class="... flex items-center justify-between ... py-6">
    <div class="flex items-center gap-4">
        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-primary">
            <SomeIcon :size="22" class="text-primary-foreground" />
        </div>
        <div>
            <h1 class="text-foreground text-2xl font-black tracking-tight sm:text-3xl">Page Title</h1>
            <p class="text-muted-foreground text-sm">Subtitle or count</p>
        </div>
    </div>
    <Button ...>Action</Button>   <!-- if the page has a primary action -->
</header>
```

Replace it with `PageToolbar`:

```vue
<PageToolbar>
    <template #left>
        <h1 class="text-foreground text-lg font-bold tracking-tight">Page Title</h1>
        <span class="text-muted-foreground/70 font-mono text-xs tabular-nums">Subtitle/count</span>
    </template>
    <template #right>
        <Button size="sm" ...>Action</Button>   <!-- only if the page had a primary action; else omit the right slot entirely -->
    </template>
</PageToolbar>
```

Rules:
- **Title** → `<h1 class="text-foreground text-lg font-bold tracking-tight">` in the `#left` slot (keep the exact title text).
- **Subtitle/count** → `<span class="text-muted-foreground/70 font-mono text-xs tabular-nums">` after the h1 in the `#left` slot. If the subtitle is a count (e.g., "3 backups"), keep the number; if it's prose (e.g., "Track your income"), keep it as plain muted text (drop `font-mono tabular-nums` for prose subtitles).
- **Primary action button** (if present) → `#right` slot, keep its `@click`/`variant`/icon, add `size="sm"`. If no action, omit `#right`.
- **Add** `import PageToolbar from '@/components/PageToolbar.vue';` (place it to satisfy the project's `import/order` rule — after `@/components/ui/...` imports, before `@/layouts/...`).
- **Remove the now-unused header icon import** (e.g., `Wallet`, `Folder`, `Database`, etc.) **only if** it's not used elsewhere in the file. If still used (e.g., in an empty state), keep it.
- **Do NOT change the page body** (forms, lists, cards, modals) — only the header block + the import.
- Reference: `notes/index.vue`, `finance/index.vue`, `tags/index.vue` already use `PageToolbar` this way (from Plans 2-3).

- [ ] **Step 2: Lint all 12 files**

```bash
npx eslint resources/js/pages/notes/create.vue resources/js/pages/notes/edit.vue resources/js/pages/finance/create.vue resources/js/pages/finance/edit.vue resources/js/pages/tags/create.vue resources/js/pages/tags/edit.vue resources/js/pages/tags/show.vue resources/js/pages/api-keys/index.vue resources/js/pages/backups/index.vue resources/js/pages/summarizer/index.vue resources/js/pages/temp-upload/index.vue resources/js/pages/Spotify.vue --fix; echo "exit: $?"
```
Expected: exit 0 (the `--fix` cleans import order + any unused-import left behind; remove any unused icon import it flags).

- [ ] **Step 3: Confirm zero decorative headers remain**

```bash
grep -rlE 'rounded-xl bg-primary">|text-2xl font-black' resources/js/pages resources/js/layouts 2>/dev/null | grep -vE 'excalidraw' || echo "FULLY CLEAN"
```
Expected: `FULLY CLEAN` (no page left with the icon-square header pattern).

- [ ] **Step 4: Build**

```bash
npm run build 2>&1 | tail -2
```
Expected: succeeds.

- [ ] **Step 5: Stage (no commit)**

```bash
git add resources/js/pages/notes/create.vue resources/js/pages/notes/edit.vue resources/js/pages/finance/create.vue resources/js/pages/finance/edit.vue resources/js/pages/tags/create.vue resources/js/pages/tags/edit.vue resources/js/pages/tags/show.vue resources/js/pages/api-keys/index.vue resources/js/pages/backups/index.vue resources/js/pages/summarizer/index.vue resources/js/pages/temp-upload/index.vue resources/js/pages/Spotify.vue
```
Pause for review.

---

## Task 3: Verification gate

- [ ] **Step 1: Build**

```bash
npm run build 2>&1 | tail -2
```
Must succeed.

- [ ] **Step 2: Lint the full set touched by this plan**

```bash
npx eslint resources/js/pages/notes/show.vue resources/js/pages/notes/create.vue resources/js/pages/notes/edit.vue resources/js/pages/finance/create.vue resources/js/pages/finance/edit.vue resources/js/pages/tags/create.vue resources/js/pages/tags/edit.vue resources/js/pages/tags/show.vue resources/js/pages/api-keys/index.vue resources/js/pages/backups/index.vue resources/js/pages/summarizer/index.vue resources/js/pages/temp-upload/index.vue resources/js/pages/Spotify.vue 2>&1 | tail -8; echo "exit: $?"
```
Exit 0.

- [ ] **Step 3: Confirm no decorative headers remain anywhere**

```bash
grep -rE 'rounded-xl bg-primary">|text-2xl font-black' resources/js/pages resources/js/layouts resources/js/components 2>/dev/null | grep -vE 'excalidraw' || echo "FULLY CLEAN"
```
Expected: `FULLY CLEAN`.

- [ ] **Step 4: Manual visual check**

`npm run dev`. Visit `/notes/{id}` (centered reading column, prose forward), and skim a few swept pages (`/notes/create`, `/finance/create`, `/tags/create`, `/api-keys`, `/backups`, `/spotify`) — each should show the slim `PageToolbar` (title + count/subtitle + any action) instead of the icon-square header. Form bodies unchanged.

- [ ] **Step 5: Report** Plan 4 complete. Do NOT commit. Note the only remaining Cockpit work is Phase 5 (command palette).

---

## Self-Review Notes

- **Spec coverage:** Section 3 Note show (reading-quiet, wide-ish centered column) — Task 1 `max-w-3xl` column + it was already prose-forward/no-box. Section 2.1 (kill decorative header on every page) — Task 2 sweeps all 12 remaining pages. Section 3 create/edit/forms/tools (consistent chrome) — headers → toolbar; form bodies kept (borderless deferred as noted).
- **Accent fix:** Note show delete button red → destructive (Task 1 step 2).
- **Deferred:** borderless form bodies (forms keep their Card — acceptable; header-kill is the main fix); command palette (Phase 5).
- **Note on the sweep:** Task 2 is a rule-based transformation across 12 pages (each header differs slightly). The rule + reference toolbars (Notes/Finance/Tags index) + per-page lint/`--fix` make it deterministic enough; the implementer reads each page's header, extracts title/subtitle/action, and applies the template. If any page's header deviates structurally (e.g., Spotify's connection pill), keep the non-header content and place the title (+ pill if it's metadata) into the toolbar slots.
- **Placeholder scan:** Task 1 has exact edits; Task 2 has the rule + template + reference (a sweep can't list 12 full rewrites, but each transformation is fully specified by the rule). No "TBD".
- **No auto-commit.**
