<?php

use App\Actions\Note\CreateNote;
use App\Actions\Note\UpdateNote;
use App\Console\Commands\SummarizePendingNotes;
use App\Jobs\SummarizeLinkJob;
use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;

test('CreateNote auto-summarizes public notes with a link', function () {
    Queue::fake();

    (new CreateNote)->execute(Request::create('/', 'POST'), [
        'name' => 'Public',
        'link' => 'https://example.com',
        'is_public' => true,
    ]);

    Queue::assertPushed(SummarizeLinkJob::class);
});

test('CreateNote does NOT auto-summarize private notes', function () {
    Queue::fake();

    (new CreateNote)->execute(Request::create('/', 'POST'), [
        'name' => 'Private',
        'link' => 'https://example.com',
        'is_public' => false,
    ]);

    Queue::assertNotPushed(SummarizeLinkJob::class);
});

test('UpdateNote auto-summarizes public notes when link changes', function () {
    Queue::fake();
    $note = Note::factory()->create(['link' => 'https://old.example.com', 'is_public' => true]);

    (new UpdateNote)->execute($note, Request::create('/', 'PUT'), [
        'link' => 'https://new.example.com',
        'is_public' => true,
    ]);

    Queue::assertPushed(SummarizeLinkJob::class);
});

test('UpdateNote does NOT auto-summarize private notes when link changes', function () {
    Queue::fake();
    $note = Note::factory()->create(['link' => 'https://old.example.com', 'is_public' => false]);

    (new UpdateNote)->execute($note, Request::create('/', 'PUT'), [
        'link' => 'https://new.example.com',
        'is_public' => false,
    ]);

    Queue::assertNotPushed(SummarizeLinkJob::class);
});

test('summarize-pending command only dispatches for public notes', function () {
    Queue::fake();
    $public = Note::factory()->create([
        'link' => 'https://example.com/a', 'link_summarize' => null, 'is_public' => true,
    ]);
    $private = Note::factory()->create([
        'link' => 'https://example.com/b', 'link_summarize' => null, 'is_public' => false,
    ]);

    Artisan::call('notes:summarize-pending');

    Queue::assertPushed(SummarizeLinkJob::class, fn ($job) => $job->noteId === $public->id);
    Queue::assertNotPushed(SummarizeLinkJob::class, fn ($job) => $job->noteId === $private->id);
});

test('summarize-pending gives up on a link after MAX_FAILURES failed jobs', function () {
    Queue::fake();
    $stuck = Note::factory()->create([
        'link' => 'https://example.com/stuck', 'link_summarize' => null, 'is_public' => true,
        'link_summarize_failures' => SummarizePendingNotes::MAX_FAILURES,
    ]);
    $retry = Note::factory()->create([
        'link' => 'https://example.com/retry', 'link_summarize' => null, 'is_public' => true,
        'link_summarize_failures' => 1,
    ]);

    Artisan::call('notes:summarize-pending');

    Queue::assertPushed(SummarizeLinkJob::class, fn ($job) => $job->noteId === $retry->id);
    Queue::assertNotPushed(SummarizeLinkJob::class, fn ($job) => $job->noteId === $stuck->id);
});

test('a SummarizeLinkJob that exhausts its retries counts a failure for that link only', function () {
    $note = Note::factory()->create(['link' => 'https://example.com/a', 'link_summarize' => null]);

    (new SummarizeLinkJob($note->id, 'https://example.com/a'))->failed(new RuntimeException('boom'));
    // A job for a link the note no longer has must not count against the new link
    (new SummarizeLinkJob($note->id, 'https://example.com/old'))->failed(new RuntimeException('boom'));

    expect($note->fresh()->link_summarize_failures)->toBe(1);
});

test('UpdateNote resets the failure count when the link changes', function () {
    Queue::fake();
    $note = Note::factory()->create([
        'link' => 'https://example.com/a', 'link_summarize' => null, 'is_public' => true,
        'link_summarize_failures' => 3,
    ]);

    (new UpdateNote)->execute($note, Request::create('/', 'PUT'), ['link' => 'https://example.com/b']);

    expect($note->fresh()->link_summarize_failures)->toBe(0);
    Queue::assertPushed(SummarizeLinkJob::class);
});
