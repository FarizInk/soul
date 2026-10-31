<?php

use App\Models\Note;
use App\Models\Tag;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Str;

use function Pest\Laravel\actingAs;

test('guests cannot search', function () {
    $this->getJson(route('search', ['q' => 'x']))->assertUnauthorized();
});

test('search finds private notes, tags and transactions with preview data', function () {
    actingAs(User::factory()->create());
    $tag = Tag::factory()->create(['name' => 'Coffee']);
    $note = Note::factory()->create(['name' => 'Coffee beans', 'description' => '<p>Try the <b>Gayo</b> roast</p>', 'is_public' => false]);
    $note->tags()->attach($tag->id, ['related_type' => 'note']);
    Note::factory()->create(['name' => 'Unrelated', 'description' => 'nothing']);
    Transaction::create(['id' => (string) Str::uuid7(), 'type' => 'expense', 'amount' => 25000, 'description' => 'Coffee at Kopi Kenangan', 'transaction_date' => '2026-10-30']);

    $this->getJson(route('search', ['q' => 'coffee']))
        ->assertOk()
        ->assertJsonCount(1, 'notes')
        ->assertJsonPath('notes.0.id', $note->id)
        ->assertJsonPath('notes.0.excerpt', 'Try the Gayo roast')
        ->assertJsonPath('notes.0.tags.0.name', 'Coffee')
        ->assertJsonPath('tags.0.id', $tag->id)
        ->assertJsonPath('tags.0.notes_count', 1)
        ->assertJsonPath('transactions.0.amount', 25000)
        ->assertJsonPath('transactions.0.date', '2026-10-30');
});

test('a scope limits the result kinds and an empty query lists popular tags only', function () {
    actingAs(User::factory()->create());
    Tag::factory()->create(['name' => 'Coffee']);
    Note::factory()->create(['name' => 'Coffee beans']);

    $this->getJson(route('search', ['q' => 'coffee', 'scope' => 'tags']))
        ->assertJsonCount(0, 'notes')
        ->assertJsonCount(1, 'tags');

    $this->getJson(route('search', ['q' => '', 'scope' => 'tags']))
        ->assertJsonCount(1, 'tags')
        ->assertJsonCount(0, 'notes');
});

test('like wildcards in the query are matched literally', function () {
    actingAs(User::factory()->create());
    Note::factory()->create(['name' => 'Budget 100% done']);
    Note::factory()->create(['name' => 'Something else']);

    $this->getJson(route('search', ['q' => '%']))->assertJsonCount(1, 'notes');
});
