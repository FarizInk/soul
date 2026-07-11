# Note Detail — Summarize Loading Indicator

**Date:** 2026-07-11
**Branch:** feat/twitch-redesign
**Status:** Approved

## Problem

On the note detail page (`resources/js/pages/notes/show.vue`), the "AI Summary" panel renders only when `link_summarize` is non-null (line 195). When a note has a `link` but `link_summarize` is null — i.e. summarization is queued, running, or has failed — there is **no indication** of what's happening. The user can't tell whether to wait, whether it failed, or how to retry.

## Goal

Show accurate summarization status on the note detail page:

- **done** — summary exists → show the summary panel (unchanged).
- **pending** — a `SummarizeLinkJob` for this note is in the queue → show a loading spinner + poll until it resolves.
- **idle** — link set, no summary, no queued job (failed all retries / waiting for the 15-min schedule) → show "Summary not ready" + a **Retry now** button that dispatches a fresh job.

## Non-goals

- The API `show` endpoint (fariz.dev consumer) is **not** in scope. It can later re-use the same action with one line; deferred per YAGNI.
- The notes **list** page is not in scope — status is only computed for the detail view (avoids N+1 in lists).
- No SSE / WebSocket. Polling is sufficient.

## Approach

Backend computes a `summarize_status` flag by inspecting the `jobs` table; the frontend polls via Inertia partial reload while `pending`. Retry dispatches a new `SummarizeLinkJob` **asynchronously** (not the synchronous `RegenerateNoteSummarize` action, which can block up to 10 minutes).

## Backend

### 1. New action `app/Actions/Note/GetNoteSummarizeStatus.php`

```php
public function execute(Note $note): ?string
```

Returns:

| Condition | Return |
|---|---|
| no `link` | `null` |
| `link_summarize` non-null | `'done'` |
| a `SummarizeLinkJob` for `$note->id` exists in the `jobs` table | `'pending'` |
| otherwise | `'idle'` |

Pending-job check (same dedup pattern used by `notes:summarize-pending`):

```php
DB::table('jobs')
    ->where('payload', 'like', '%SummarizeLinkJob%')
    ->where('payload', 'like', '%'.$note->id.'%')
    ->exists();
```

Implemented as an **action** (not a model accessor) so it only runs where explicitly invoked — no N+1 in list views, and it matches the codebase's Actions pattern.

### 2. `Web\NoteController::show`

Pass `summarize_status` as a **separate** Inertia prop (computed via the action), alongside the existing `note` prop. Keeping it separate from the `note` object makes the partial-reload target explicit.

### 3. New web route `POST /notes/{note}/summarize`

- File: `app/Http/Routes/WebNoteRoute.php` → `notes.summarize`
- Controller: `Web\NoteController@summarize`
- Behavior:
  1. If the note has no `link`, redirect back with an error flash.
  2. Compute status via `GetNoteSummarizeStatus`. If already `'pending'`, redirect back with a flash ("Summarization already in progress") — **dedup**, no duplicate job.
  3. Otherwise `SummarizeLinkJob::dispatch($note->id, $note->link)` (async) and redirect back with a success flash.
- Then regenerate Wayfinder (`php artisan wayfinder:generate`) so `notesRoute.summarize(id)` is available in TS.

## Frontend — `resources/js/pages/notes/show.vue`

### Props

Add `summarize_status: string | null` to `defineProps`.

### Summary section states (replaces lines 193–208)

- `note.link_summarize` truthy → existing AI Summary panel.
- `note.link && summarize_status === 'pending'` → spinner (`Loader2` from lucide) + "Summarizing…"
- `note.link && summarize_status === 'idle'` → "Summary not ready" text + **Retry now** button.

### Polling

While `summarize_status === 'pending'`, run a `setInterval` (5s) that calls:

```js
router.reload({ only: ['note', 'summarize_status'] });
```

- Start on mount if pending; stop when status becomes `done` or `idle`.
- Clean up on `onUnmounted`.
- Safety cap: stop after ~15 minutes of continuous polling and fall back to the `idle` view (prevents infinite polling if a job is stuck).

Use a `watch` on `summarize_status` / `link_summarize` to start/stop the interval reactively as partial reloads update the props.

### Retry button

```js
router.post(notesRoute.summarize(note.id).url);
```

Inertia POST → controller dispatches job → redirects back → page reloads with `summarize_status === 'pending'` → polling starts.

## Testing (Pest)

- `GetNoteSummarizeStatus` action:
  - no link → `null`
  - `link_summarize` set → `'done'`
  - job queued (use `Queue::fake()` + `SummarizeLinkJob::dispatch`, then assert status `'pending'`) → `'pending'`
  - link set, no summary, no job → `'idle'`
- `POST /notes/{note}/summarize`:
  - dispatches `SummarizeLinkJob` (assert with `Queue::fake()`)
  - dedup: when already pending, does **not** dispatch a second job
  - no link → error flash, no dispatch

## Files touched

- `app/Actions/Note/GetNoteSummarizeStatus.php` — new
- `app/Http/Controllers/Web/NoteController.php` — add `summarize()`, pass status in `show()`
- `app/Http/Routes/WebNoteRoute.php` — add `notes.summarize` route
- `resources/js/routes/notes/*` — regenerated by Wayfinder
- `resources/js/pages/notes/show.vue` — 3-state summary section + polling + retry button
- `tests/Feature/...` (or `tests/Unit/...`) — Pest tests for the action + route
