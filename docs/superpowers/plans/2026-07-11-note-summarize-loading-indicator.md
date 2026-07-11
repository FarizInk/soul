# Note Detail — Summarize Loading Indicator Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Show accurate summarize status (loading / retry / done) on the note detail page, with polling and a manual retry button.

**Architecture:** A backend action `GetNoteSummarizeStatus` inspects the `jobs` table to report `pending`/`idle`/`done`/`null`. The web `show` controller passes it as an Inertia prop. A new `POST /notes/{note}/summarize` route dispatches `SummarizeLinkJob` asynchronously (with dedup). The frontend polls via Inertia partial reload while `pending` and shows a Retry button when `idle`.

**Tech Stack:** Laravel 12 (PHP), Inertia.js v3 + Vue 3 TS, Pest 4, Tailwind v4, Wayfinder 0.1.9, YALR class-based routing.

## Global Constraints

- Routes live in `app/Http/Routes/*.php` (YALR), NOT `routes/web.php`. After adding a route, regenerate Wayfinder: `./mayo artisan wayfinder:generate`.
- Run tests: `./mayo artisan test --filter <TestName>`. Test env: SQLite in-memory, `QUEUE_CONNECTION=sync` — so `dispatch()` runs inline (does NOT write a `jobs` row). To simulate a queued job in tests, insert a row into the `jobs` table directly. To assert a dispatch without running it, use `Queue::fake()`.
- `jobs` table columns: `id, queue, payload, attempts, reserved_at, available_at, created_at`.
- Frontend route helpers come from Wayfinder: `import notesRoute from '@/routes/notes'` → e.g. `notesRoute.show(id).url`.
- Match existing code style: Actions in `app/Actions/<Domain>/`, controllers delegate to Actions, Pest `test('...', fn () => ...)` syntax, lucide-vue-next icons, semantic Tailwind tokens (`text-muted-foreground`, `bg-muted`, `border-primary`, etc.).
- This branch is `feat/twitch-redesign`. Commit per task. Do not commit unrelated pre-existing uncommitted files (SummarizerService, SummarizeLinkJob, etc.) — commit only the files each task touches.

---

## File Structure

- **Create** `app/Actions/Note/GetNoteSummarizeStatus.php` — derives a note's summarize status from `link`, `link_summarize`, and the `jobs` table. One method `execute(Note): ?string`.
- **Create** `tests/Feature/NoteSummarizeStatusTest.php` — Pest tests for the action (4 cases).
- **Create** `tests/Feature/NoteWebTest.php` — Pest tests for the web `show` prop and the `summarize` route.
- **Modify** `app/Http/Controllers/Web/NoteController.php` — `show()` passes `summarize_status`; new `summarize()` method.
- **Modify** `app/Http/Routes/WebNoteRoute.php` — add `POST /{note}/summarize` named `notes.summarize`.
- **Regenerate** `resources/js/routes/notes/*` via Wayfinder (adds `summarize`).
- **Modify** `resources/js/pages/notes/show.vue` — 3-state summary section, polling, retry button.

---

### Task 1: `GetNoteSummarizeStatus` action

**Files:**
- Create: `app/Actions/Note/GetNoteSummarizeStatus.php`
- Test: `tests/Feature/NoteSummarizeStatusTest.php`

**Interfaces:**
- Produces: `App\Actions\Note\GetNoteSummarizeStatus::execute(Note $note): ?string` returning `'pending' | 'idle' | 'done' | null`.

- [ ] **Step 1: Write the failing tests**

Create `tests/Feature/NoteSummarizeStatusTest.php`:

```php
<?php

use App\Actions\Note\GetNoteSummarizeStatus;
use App\Jobs\SummarizeLinkJob;
use App\Models\Note;
use Illuminate\Support\Facades\DB;

test('returns null when note has no link', function () {
    $note = Note::factory()->create(['link' => null]);

    expect((new GetNoteSummarizeStatus)->execute($note))->toBeNull();
});

test('returns done when link_summarize is set', function () {
    $note = Note::factory()->create([
        'link' => 'https://example.com',
        'link_summarize' => 'Some summary text.',
    ]);

    expect((new GetNoteSummarizeStatus)->execute($note))->toBe('done');
});

test('returns pending when a SummarizeLinkJob is queued for the note', function () {
    $note = Note::factory()->create([
        'link' => 'https://example.com',
        'link_summarize' => null,
    ]);

    // Simulate a queued job (test env uses QUEUE_CONNECTION=sync, so dispatch() won't write a row).
    DB::table('jobs')->insert([
        'id' => 'test-job-pending',
        'queue' => 'default',
        'payload' => json_encode([
            'displayName' => 'App\\Jobs\\SummarizeLinkJob',
            'data' => [
                'commandName' => 'App\\Jobs\\SummarizeLinkJob',
                'command' => serialize(new SummarizeLinkJob($note->id, $note->link)),
            ],
        ]),
        'attempts' => 0,
        'available_at' => time(),
        'created_at' => time(),
    ]);

    expect((new GetNoteSummarizeStatus)->execute($note))->toBe('pending');
});

test('returns idle when link set, no summary, no queued job', function () {
    $note = Note::factory()->create([
        'link' => 'https://example.com',
        'link_summarize' => null,
    ]);

    expect((new GetNoteSummarizeStatus)->execute($note))->toBe('idle');
});
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `./mayo artisan test --filter=GetNoteSummarizeStatus`
Expected: FAIL — `Class "App\Actions\Note\GetNoteSummarizeStatus" not found`.

- [ ] **Step 3: Write the action**

Create `app/Actions/Note/GetNoteSummarizeStatus.php`:

```php
<?php

namespace App\Actions\Note;

use App\Models\Note;
use Illuminate\Support\Facades\DB;

class GetNoteSummarizeStatus
{
    /**
     * Determine the summarization status of a note's link.
     *
     * @return string|null  'pending' | 'idle' | 'done' | null
     */
    public function execute(Note $note): ?string
    {
        if (! $note->link) {
            return null;
        }

        if ($note->link_summarize) {
            return 'done';
        }

        $hasQueuedJob = DB::table('jobs')
            ->where('payload', 'like', '%SummarizeLinkJob%')
            ->where('payload', 'like', '%'.$note->id.'%')
            ->exists();

        return $hasQueuedJob ? 'pending' : 'idle';
    }
}
```

- [ ] **Step 4: Run tests to verify they pass**

Run: `./mayo artisan test --filter=GetNoteSummarizeStatus`
Expected: PASS — 4 tests.

- [ ] **Step 5: Commit**

```bash
git add app/Actions/Note/GetNoteSummarizeStatus.php tests/Feature/NoteSummarizeStatusTest.php
git commit -m "feat(notes): add GetNoteSummarizeStatus action"
```

---

### Task 2: Wire `summarize_status` into the web `show` page

**Files:**
- Modify: `app/Http/Controllers/Web/NoteController.php` (the `show()` method)
- Test: `tests/Feature/NoteWebTest.php` (create)

**Interfaces:**
- Consumes: `App\Actions\Note\GetNoteSummarizeStatus::execute(Note): ?string` (from Task 1).
- Produces: Inertia prop `summarize_status: string|null` on the `notes/show` page.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/NoteWebTest.php`:

```php
<?php

use App\Models\Note;
use App\Models\User;

use function Pest\Laravel\actingAs;

test('show note page includes summarize_status prop', function () {
    // File-less note => attachPresignedUrls no-ops => no S3 needed.
    $note = Note::factory()->create([
        'link' => 'https://example.com',
        'link_summarize' => null,
    ]);

    actingAs(User::factory()->create())
        ->get(route('notes.show', $note))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('props.summarize_status', 'idle'));
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `./mayo artisan test --filter="show note page includes summarize_status"`
Expected: FAIL — Inertia prop `summarize_status` not present.

- [ ] **Step 3: Wire the prop into `show()`**

In `app/Http/Controllers/Web/NoteController.php`, replace the `show()` method body's return with one that includes the status. The controller already has `use App\Actions\Note as NoteActions;` (from a prior change). Update `show()`:

```php
public function show(Note $note): Response
{
    $note->load(['tags', 'files']);
    FileHelper::attachPresignedUrls($note->files);

    return Inertia::render('notes/show', [
        'note' => $note,
        'summarize_status' => (new NoteActions\GetNoteSummarizeStatus)->execute($note),
    ]);
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `./mayo artisan test --filter="show note page includes summarize_status"`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Http/Controllers/Web/NoteController.php tests/Feature/NoteWebTest.php
git commit -m "feat(notes): expose summarize_status on note detail page"
```

---

### Task 3: `POST /notes/{note}/summarize` route (async dispatch + dedup)

**Files:**
- Modify: `app/Http/Routes/WebNoteRoute.php`
- Modify: `app/Http/Controllers/Web/NoteController.php` (add `summarize()` method + `SummarizeLinkJob` import)
- Regenerate: Wayfinder routes
- Test: `tests/Feature/NoteWebTest.php` (append)

**Interfaces:**
- Consumes: `App\Actions\Note\GetNoteSummarizeStatus` (for dedup check); `App\Jobs\SummarizeLinkJob` (dispatch).
- Produces: named route `notes.summarize` → Wayfinder `notesRoute.summarize(noteId).url`.

- [ ] **Step 1: Write the failing tests**

Append to `tests/Feature/NoteWebTest.php` (add imports at top: `use App\Jobs\SummarizeLinkJob;`, `use Illuminate\Support\Facades\DB;`, `use Illuminate\Support\Facades\Queue;`, and `use function Pest\Laravel\post;`):

```php
test('summarize route dispatches SummarizeLinkJob', function () {
    Queue::fake();
    $note = Note::factory()->create(['link' => 'https://example.com', 'link_summarize' => null]);

    actingAs(User::factory()->create())
        ->post(route('notes.summarize', $note))
        ->assertRedirect(route('notes.show', $note));

    Queue::assertPushed(SummarizeLinkJob::class, fn ($job) => $job->noteId === $note->id);
});

test('summarize route skips dispatch when already pending', function () {
    Queue::fake();
    $note = Note::factory()->create(['link' => 'https://example.com', 'link_summarize' => null]);

    DB::table('jobs')->insert([
        'id' => 'test-job-dedup',
        'queue' => 'default',
        'payload' => json_encode([
            'displayName' => 'App\\Jobs\\SummarizeLinkJob',
            'data' => [
                'commandName' => 'App\\Jobs\\SummarizeLinkJob',
                'command' => serialize(new SummarizeLinkJob($note->id, $note->link)),
            ],
        ]),
        'attempts' => 0,
        'available_at' => time(),
        'created_at' => time(),
    ]);

    actingAs(User::factory()->create())
        ->post(route('notes.summarize', $note))
        ->assertRedirect(route('notes.show', $note));

    Queue::assertNotPushed(SummarizeLinkJob::class);
});

test('summarize route does not dispatch when note has no link', function () {
    Queue::fake();
    $note = Note::factory()->create(['link' => null]);

    actingAs(User::factory()->create())
        ->post(route('notes.summarize', $note))
        ->assertRedirect(route('notes.show', $note));

    Queue::assertNotPushed(SummarizeLinkJob::class);
});
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `./mayo artisan test --filter=summarize`
Expected: FAIL — route `notes.summarize` not defined.

- [ ] **Step 3: Add the route**

In `app/Http/Routes/WebNoteRoute.php`, inside the `auth` + `notes` prefix group, add after the `update` line:

```php
$this->router->post('/{note}/summarize', [NoteController::class, 'summarize'])->name('notes.summarize');
```

- [ ] **Step 4: Add the controller method + import**

In `app/Http/Controllers/Web/NoteController.php`:

Add to the imports (top of file, alongside the other `use` statements):

```php
use App\Jobs\SummarizeLinkJob;
```

Add the `summarize()` method (e.g. after `update()`):

```php
public function summarize(Note $note): \Symfony\Component\HttpFoundation\Response
{
    if (! $note->link) {
        return redirect()->route('notes.show', $note)
            ->with('error', 'This note has no link to summarize.');
    }

    $status = (new NoteActions\GetNoteSummarizeStatus)->execute($note);

    if ($status === 'pending') {
        return redirect()->route('notes.show', $note)
            ->with('success', 'Summarization is already in progress.');
    }

    SummarizeLinkJob::dispatch($note->id, $note->link);

    return redirect()->route('notes.show', $note)
        ->with('success', 'Summarization started.');
}
```

- [ ] **Step 5: Regenerate Wayfinder**

Run: `./mayo artisan wayfinder:generate`
Expected: Wayfinder regenerates `resources/js/routes/notes/*`; `summarize` now exists.

Verify: `grep -rn "summarize" resources/js/routes/notes/` should show the new route helper.

- [ ] **Step 6: Run tests to verify they pass**

Run: `./mayo artisan test --filter=summarize`
Expected: PASS — 3 tests.

- [ ] **Step 7: Commit**

```bash
git add app/Http/Routes/WebNoteRoute.php app/Http/Controllers/Web/NoteController.php tests/Feature/NoteWebTest.php resources/js/routes/notes/
git commit -m "feat(notes): add async summarize route with dedup"
```

---

### Task 4: Frontend — 3-state summary section + polling + retry

**Files:**
- Modify: `resources/js/pages/notes/show.vue`

**Interfaces:**
- Consumes: Inertia prop `summarize_status: string|null` (Task 2); Wayfinder `notesRoute.summarize(id).url` (Task 3).

Note: there is no frontend test framework (Vitest) configured in this project. This task is verified manually.

- [ ] **Step 1: Update the script setup — props, imports, polling, retry**

In `resources/js/pages/notes/show.vue`:

a) Add `Loader2`, `RotateCcw` to the lucide import list, and import `onMounted, onUnmounted, watch` from `vue`. The lucide import block currently starts with `Edit, Trash2, ExternalLink, ...`. Add `Loader2` and `RotateCcw` (alphabetical-ish, anywhere in the list). The vue import line `import { computed, ref } from 'vue';` — there is no such line currently; the file has no vue import (it uses no refs yet). Add at the top of `<script setup>`:

```js
import { ref, onMounted, onUnmounted, watch } from 'vue';
```

b) Add `summarize_status` to `defineProps`:

```js
const pageProps = defineProps<{
    note: {
        id: string;
        name: string;
        link: string | null;
        link_summarize: string | null;
        description: string | null;
        is_public: boolean;
        is_favorite: boolean;
        created_at: string;
        updated_at: string;
        tags: Array<{ id: string; name: string; color: string }>;
        files: Array<{
            id: string;
            original_name: string;
            filename: string;
            mime_type: string;
            size: number;
            presigned_url: string | null;
        }>;
    };
    summarize_status: string | null;
}>();
```

c) Add polling + retry logic after the existing helper functions (e.g. after `formatDate`):

```js
// --- Summarize status polling ---
let pollTimer: ReturnType<typeof setInterval> | null = null;
const pollCount = ref(0);
const retrying = ref(false);
const MAX_POLLS = 180; // ~15 min at 5s

const stopPolling = () => {
    if (pollTimer !== null) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
};

const startPolling = () => {
    if (pollTimer !== null) return;
    pollCount.value = 0;
    pollTimer = setInterval(() => {
        pollCount.value += 1;
        if (pollCount.value > MAX_POLLS) {
            stopPolling();
            return;
        }
        router.reload({ only: ['note', 'summarize_status'] });
    }, 5000);
};

watch(
    () => [pageProps.summarize_status, pageProps.note.link_summarize] as const,
    ([status, linkSummarize]) => {
        if (linkSummarize) {
            stopPolling();
        } else if (status === 'pending') {
            startPolling();
        } else {
            stopPolling();
        }
    },
    { immediate: true },
);

onUnmounted(stopPolling);

const retrySummarize = () => {
    retrying.value = true;
    router.post(notesRoute.summarize(pageProps.note.id).url, {}, {
        onFinish: () => {
            retrying.value = false;
        },
    });
};
```

- [ ] **Step 2: Replace the AI Summary section with the 3-state version**

Replace the existing AI Summary block (the `<div v-if="pageProps.note.link_summarize" ...>...</div>` that contains the "AI Summary" label and `v-html="pageProps.note.link_summarize"`) with:

```html
<!-- AI Summary (done) -->
<div
    v-if="pageProps.note.link_summarize"
    class="border-l-2 border-primary bg-muted/30 my-6 rounded-r-lg p-4"
>
    <div class="mb-2 flex items-center gap-1.5">
        <Sparkles :size="12" class="text-primary" />
        <span class="text-primary text-[10px] font-semibold tracking-wide uppercase">
            AI Summary
        </span>
    </div>
    <div
        class="prose prose-invert prose-sm text-muted-foreground/70 max-w-none"
        v-html="pageProps.note.link_summarize"
    />
</div>

<!-- Summarizing (pending) -->
<div
    v-else-if="pageProps.note.link && pageProps.summarize_status === 'pending'"
    class="border-l-2 border-primary/40 bg-muted/20 my-6 flex items-center gap-2 rounded-r-lg p-4"
>
    <Loader2 :size="14" class="text-primary animate-spin" />
    <span class="text-muted-foreground text-sm">Summarizing…</span>
</div>

<!-- Idle: not ready, retry -->
<div
    v-else-if="pageProps.note.link && pageProps.summarize_status === 'idle'"
    class="border-border bg-muted/20 my-6 flex items-center justify-between gap-3 rounded-lg border p-4"
>
    <div class="flex items-center gap-2">
        <Sparkles :size="14" class="text-muted-foreground/60" />
        <span class="text-muted-foreground text-sm">Summary not ready</span>
    </div>
    <Button
        variant="ghost"
        size="sm"
        class="h-7"
        :disabled="retrying"
        @click="retrySummarize"
    >
        <Loader2 v-if="retrying" :size="13" class="animate-spin" />
        <RotateCcw v-else :size="13" />
        <span>Retry</span>
    </Button>
</div>
```

- [ ] **Step 3: Lint the frontend**

Run: `npm run lint` (or `docker exec soul-app-1 npm run lint` if run inside container)
Expected: no errors in `show.vue`.

- [ ] **Step 4: Manual verification**

The dev server (Octane) auto-reloads on file change. In the browser:

1. Visit a note that has a `link` and `link_summarize = null` and no queued job (e.g. the `fariz.dev` test note). Expected: "Summary not ready" + **Retry** button (idle state).
2. Click **Retry**. Expected: button shows spinner briefly, page redirects back, "Summarizing…" spinner appears (pending state), polls every 5s.
3. When the job completes (9router responsive), expected: spinner is replaced by the AI Summary panel (done state).
4. To force the pending state to persist, stop the worker (`docker exec soul-app-1 supervisorctl stop queue-worker` is unavailable — no socket; instead run `./mayo artisan tinker` and dispatch a job for the note, then visit the page while the worker is busy/slow). Confirm the spinner shows and polling reloads props.

- [ ] **Step 5: Commit**

```bash
git add resources/js/pages/notes/show.vue
git commit -m "feat(notes): loading + retry UI for summarize on note detail"
```

---

## Self-Review

**Spec coverage:**
- Status action (done/pending/idle/null) → Task 1.
- `show` passes `summarize_status` prop → Task 2.
- Async retry route + dedup + Wayfinder → Task 3.
- 3-state UI + polling + retry button → Task 4.
- Pest tests for action (4) + show (1) + route (3) → Tasks 1–3. Frontend manually verified (no Vitest in project).
- Non-goals respected: API `show` not touched; notes list not touched.

**Placeholder scan:** none — all code is complete.

**Type consistency:**
- Action returns `?string` with values `'pending'|'idle'|'done'|null` — matches controller usage (`=== 'pending'`) and frontend (`'pending'`/`'idle'`).
- Prop name `summarize_status` consistent across controller, test, and Vue.
- Route name `notes.summarize` consistent across `WebNoteRoute.php`, test (`route('notes.summarize', $note)`), and Wayfinder (`notesRoute.summarize(id)`).
- `SummarizeLinkJob` constructor `(noteId, url)` matches dispatch `SummarizeLinkJob::dispatch($note->id, $note->link)` and the test's `new SummarizeLinkJob($note->id, $note->link)`.
