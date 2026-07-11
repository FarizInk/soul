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

    expect((new GetNoteSummarizeStatus)->execute($note))->toBe('pending');
});

test('returns idle when link set, no summary, no queued job', function () {
    $note = Note::factory()->create([
        'link' => 'https://example.com',
        'link_summarize' => null,
    ]);

    expect((new GetNoteSummarizeStatus)->execute($note))->toBe('idle');
});
