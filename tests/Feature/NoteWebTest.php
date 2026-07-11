<?php

use App\Jobs\SummarizeLinkJob;
use App\Models\Note;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

test('show note page includes summarize_status prop', function () {
    // File-less note => attachPresignedUrls no-ops => no S3 needed.
    $note = Note::factory()->create([
        'link' => 'https://example.com',
        'link_summarize' => null,
    ]);

    actingAs(User::factory()->create())
        ->get(route('notes.show', $note))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('summarize_status', 'idle'));
});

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
        'id' => 999999,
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
