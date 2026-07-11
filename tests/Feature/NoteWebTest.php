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
        ->assertInertia(fn ($page) => $page->where('summarize_status', 'idle'));
});
