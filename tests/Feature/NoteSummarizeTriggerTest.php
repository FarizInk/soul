<?php

use App\Actions\Note\CreateNote;
use App\Actions\Note\UpdateNote;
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
