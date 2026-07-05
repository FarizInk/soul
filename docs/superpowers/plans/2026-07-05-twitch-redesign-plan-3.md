# Soul × Twitch Redesign — Plan 3: Alias-Layer Cleanup

> **For agentic workers:** This plan migrates the legacy `themed-*` / `s-*` CSS class aliases (kept in Plan 1 as a temporary bridge) to standard Tailwind semantic utilities, then deletes the alias section from `app.css`. Single source of truth = the `@theme` tokens.

**Goal:** Remove the dual-color-naming layer. Every `themed-*` / `s-*` / `card-themed` / `theme-bg` class becomes the semantic utility it already aliases to. **Zero intended visual change** — the aliases already render the Twitch tokens, this just renames the classes to match.

**Approach:** Deterministic find-replace via `sed` across the 38 files (the token set is distinctive — no false matches). 3 undefined oddities handled manually. Then delete the alias block from `app.css`. Verify with build + grep.

**Inventory (pre-Plan-3):** 38 files, ~960 usages, 22 distinct tokens. Heaviest: `text-themed-primary` (210), `text-themed-secondary` (118), `bg-themed-input` (116), `bg-themed-hover` (86), `text-themed-tertiary` (77), `text-themed-quaternary` (64), `card-themed` (58), `bg-s-lime` (55), `border-s-lime` (50), `text-s-lime` (43), `ring-s-lime` (29), `text-s-ink` (16), `text-s-on-primary` (9), `text-s-violet` (8), `text-s-pink` (7), `bg-s-violet` (6), `text-s-muted` (5), `bg-themed-popover` (4), `theme-bg` (1).

**Spec reference:** `docs/superpowers/specs/2026-07-05-twitch-redesign-design.md` (Section 2: "migrate to semantic utilities, then deleted").

**Guardrails (same as Plans 1-2):** no auto-commit; don't touch `farizink.github.io/`, `app/Filament/`, `resources/js/excalidraw/`, `resources/views/excalidraw/`, `resources/views/scribe/`. Verification = `npm run build` + grep.

---

## Task 1: The authoritative migration mapping

Each legacy token → its semantic utility. This table is what `sed` applies. Opacity suffixes (e.g. `bg-s-lime/10`) are preserved automatically because the prefix token is replaced and `/10` is left intact.

| Legacy alias | → Semantic utility | Notes |
|---|---|---|
| `theme-bg` | `bg-background` | |
| `text-themed-primary` | `text-foreground` | |
| `text-themed-secondary` | `text-muted-foreground` | |
| `text-themed-tertiary` | `text-muted-foreground/70` | ≈ current `--subdued` |
| `text-themed-quaternary` | `text-muted-foreground/70` | faithful to current (alias collapsed both to `--subdued`) |
| `hover:text-themed-primary` | `hover:text-foreground` | prefix preserved by token match |
| `bg-themed-input` | `bg-popover` | surface-2 |
| `bg-themed-hover` | `bg-muted` | surface-3 |
| `bg-themed-popover` | `bg-popover` | |
| `bg-themed-card` | `bg-card` | |
| `bg-themed-sidebar` | `bg-card` | |
| `border-themed-input` | `border-input` | **run before `border-themed`** |
| `border-themed` | `border-border` | |
| `card-themed` | `bg-card border border-border rounded-lg` | compound expansion (1 → 4 classes) |
| `bg-s-lime` | `bg-primary` | opacity variants `bg-s-lime/10` etc. → `bg-primary/10` auto |
| `text-s-lime` | `text-primary` | |
| `border-s-lime` | `border-primary` | |
| `ring-s-lime` | `ring-primary` | `ring-s-lime/30` → `ring-primary/30` auto |
| `text-s-ink` | `text-primary-foreground` | white (matches current alias) |
| `text-s-on-primary` | `text-primary-foreground` | |
| `text-s-violet` | `text-primary` | |
| `bg-s-violet` | `bg-s-violet/10` → `bg-primary/10` auto | |
| `text-s-pink` | `text-gold` | |
| `text-s-muted` | `text-muted-foreground` | |
| `bg-s-canvas-dark` | `bg-background` | |

**Manual edge cases (undefined classes — not in `app.css`, render as no-op today):**
- `border-themed-quaternary` (1 use) — inspect; map to `border-border/50` or remove.
- `border-themed-hover` (1 use) — inspect; map to `border-muted` or remove.
- `bg-themed-quaternary` (1 use) — inspect; map to `bg-muted/50` or remove.

**`sed` ordering rule:** longer / more-specific tokens before shorter prefixes. Notably `border-themed-input` BEFORE `border-themed`; `bg-themed-input`/`-hover`/`-popover`/`-card`/`-sidebar` BEFORE any bare `bg-themed` (there is no bare `bg-themed` replacement, so order among these doesn't matter, but keep `border-themed-input` before `border-themed`).

---

## Task 2: Apply the migration via `sed`

**Files:** all 38 from the inventory (every file under `resources/js` and `resources/views` that grep matches, excluding `app.css`, `motion.css`, `excalidraw`, `scribe`).

- [ ] **Step 1: Run the scripted migration across all 38 files**

The script enumerates files via grep, then applies the ordered `sed` expressions. Use word boundaries (`\b`) so prefix tokens don't partially match. The `card-themed` expansion uses spaces (no `/` in replacement, so `/` delimiter is safe).

```bash
cd /home/tungau/projects/fariz/soul
pat='theme-bg|bg-s-|text-s-|border-s-|ring-s-|fill-s-|bg-themed-|text-themed-|border-themed-|card-themed'
files=$(grep -rlE "$pat" resources/js resources/views 2>/dev/null | grep -vE 'css/app\.css|css/motion\.css|excalidraw|scribe')

for f in $files; do
  sed -i \
    -e 's/\bborder-themed-input\b/border-input/g' \
    -e 's/\bborder-themed\b/border-border/g' \
    -e 's/\btext-themed-primary\b/text-foreground/g' \
    -e 's/\btext-themed-secondary\b/text-muted-foreground/g' \
    -e 's/\btext-themed-tertiary\b/text-muted-foreground\/70/g' \
    -e 's/\btext-themed-quaternary\b/text-muted-foreground\/70/g' \
    -e 's/\bbg-themed-input\b/bg-popover/g' \
    -e 's/\bbg-themed-hover\b/bg-muted/g' \
    -e 's/\bbg-themed-popover\b/bg-popover/g' \
    -e 's/\bbg-themed-card\b/bg-card/g' \
    -e 's/\bbg-themed-sidebar\b/bg-card/g' \
    -e 's/\btheme-bg\b/bg-background/g' \
    -e 's/\btext-s-on-primary\b/text-primary-foreground/g' \
    -e 's/\btext-s-ink\b/text-primary-foreground/g' \
    -e 's/\btext-s-lime\b/text-primary/g' \
    -e 's/\bbg-s-lime\b/bg-primary/g' \
    -e 's/\bborder-s-lime\b/border-primary/g' \
    -e 's/\bring-s-lime\b/ring-primary/g' \
    -e 's/\btext-s-violet\b/text-primary/g' \
    -e 's/\bbg-s-violet\b/bg-primary/g' \
    -e 's/\btext-s-pink\b/text-gold/g' \
    -e 's/\btext-s-muted\b/text-muted-foreground/g' \
    -e 's/\bbg-s-canvas-dark\b/bg-background/g' \
    -e 's/\bcard-themed\b/bg-card border border-border rounded-lg/g' \
    "$f"
done
echo "migration applied to:"; echo "$files" | wc -l; echo "files"
```

(Note: `text-s-on-primary` is replaced before `text-s-ink` is irrelevant — distinct tokens. `text-s-ink` before `text-s-on-primary`? `text-s-on-primary` contains `text-s-` but `\btext-s-ink\b` won't match inside `text-s-on-primary` because `ink` ≠ `on-primary`. Safe either order. The ordering above is fine.)

- [ ] **Step 2: Confirm zero alias tokens remain (except the 3 known oddities)**

```bash
grep -rnE "theme-bg|bg-s-|text-s-|border-s-|ring-s-|fill-s-|bg-themed-|text-themed-|border-themed-|card-themed|card-dark|card-spotlight|card-code" resources/js resources/views 2>/dev/null | grep -vE 'css/app\.css|excalidraw|scribe'
```
Expected: at most the 3 oddity lines (`border-themed-quaternary`, `border-themed-hover`, `bg-themed-quaternary`). Everything else must be gone.

- [ ] **Step 3: Handle the 3 oddities manually**

For each oddity occurrence (grep shows file:line), read the context and replace:
- `border-themed-quaternary` → `border-border/50` (faint hairline) — or remove if the element already has a border.
- `border-themed-hover` → `border-muted` — or remove.
- `bg-themed-quaternary` → `bg-muted/50` — or remove.

Pick the option that fits the element's intent (these were undefined, so they contributed nothing before — adding a faint token is a safe improvement, removal is the strictly-faithful option).

- [ ] **Step 4: Re-run the grep — expect fully clean**

```bash
grep -rnE "theme-bg|bg-s-|text-s-|border-s-|ring-s-|fill-s-|bg-themed-|text-themed-|border-themed-|card-themed|card-dark|card-spotlight|card-code" resources/js resources/views 2>/dev/null | grep -vE 'css/app\.css|excalidraw|scribe' || echo "clean"
```
Must print `clean`.

---

## Task 3: Delete the alias section from `app.css`

**Files:**
- Modify: `resources/css/app.css`

- [ ] **Step 1: Remove the entire "Legacy alias layer" block**

In `resources/css/app.css`, delete the section starting at the `/* ============================================ Legacy alias layer … */` comment and ending immediately before the next section's `/* ============================================ Animations … */` comment. This removes every `.theme-bg`, `.bg-s-*`, `.text-s-*`, `.border-themed*`, `.bg-themed-*`, `.text-themed-*`, `.card-themed`/`-dark`/`-spotlight`/`-code` rule. Leave the `:root` tokens, `@theme`, `@layer base`, Animations, Gradients, Scrollbar, Prose, and Performance Mode sections untouched.

- [ ] **Step 2: Confirm no alias definitions remain in app.css**

```bash
grep -nE "^\.(theme-bg|bg-s-|text-s-|border-themed|bg-themed|text-themed|card-themed|card-dark|card-spotlight|card-code)" resources/css/app.css || echo "alias section deleted cleanly"
```
Must print `alias section deleted cleanly`.

---

## Task 4: Verification gate

- [ ] **Step 1: Build**

```bash
npm run build 2>&1 | tail -3
```
Must succeed. If it fails, a class string was malformed by sed — find and fix it (the build error names the file).

- [ ] **Step 2: Lint all migrated files**

```bash
npx eslint $(grep -rlE "" resources/js resources/views 2>/dev/null | grep -vE 'excalidraw') 2>&1 | tail -10
```
Actually lint the migrated set specifically:
```bash
npx eslint resources/js/components resources/js/pages resources/js/layouts 2>&1 | tail -15
```
Pre-existing `no-unused-vars` errors in untouched files are out of scope; the migrated files themselves must not have NEW errors introduced by sed (sed only touches class strings, so this should be clean).

- [ ] **Step 3: Final grep — zero aliases anywhere outside app.css**

```bash
grep -rnE "theme-bg|bg-s-|text-s-|border-s-|ring-s-|fill-s-|bg-themed-|text-themed-|border-themed-|card-themed" resources/js resources/views 2>/dev/null | grep -vE 'excalidraw|scribe' || echo "FULLY CLEAN"
```
Must print `FULLY CLEAN`.

- [ ] **Step 4: Report** Plan 3 complete. Do NOT commit — leave for user review. List the file count + confirm the alias section is gone from `app.css`.

---

## Self-Review Notes

- **Zero visual change intent:** every mapping targets the exact token the Plan-1 alias already resolved to (`text-themed-primary`→`text-foreground` etc.). The one subtle exception: `text-themed-tertiary`/`-quaternary` → `text-muted-foreground/70` (≈ the current `--subdued` rendering, within ~5 units).
- **Opacity variants** (`bg-s-lime/10`, `ring-s-lime/30`, `bg-s-violet/10`, `bg-themed-input/50`) are preserved automatically by replacing only the prefix token.
- **`hover:` / `dark:` prefixes** are preserved (sed matches the bare token after the prefix). `dark:` variants remain as harmless no-ops (dark-only app); stripping them is out of scope.
- **`card-themed`** expands 1→4 classes; verified it never appears in a context where that expansion conflicts (it's always a standalone card container class).
- **3 oddities** (`border-themed-quaternary`, `border-themed-hover`, `bg-themed-quaternary`) were never defined in `app.css` — they were no-ops; manual step resolves them.
- **Deferred:** none. This completes the spec's Section 2 migration.
