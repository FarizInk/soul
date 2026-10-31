<?php

use App\Models\Note;
use App\Models\Tag;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->withoutVite();
    actingAs(User::factory()->create());
});

test('opening a tag shows its notes in the notebook', function () {
    $tag = Tag::factory()->create();

    $this->get(route('tags.show', $tag))
        ->assertRedirect(route('notes.index', ['tag' => $tag->id]));
});

test('the create and edit pages open the tag modal on the manager', function () {
    $tag = Tag::factory()->create();

    $this->get(route('tags.create'))->assertRedirect(route('tags.index', ['new' => 1]));
    $this->get(route('tags.edit', $tag))->assertRedirect(route('tags.index', ['edit' => $tag->tag]));
});

test('tags can be sorted by how many notes use them', function () {
    $busy = Tag::factory()->create(['name' => 'Busy', 'created_at' => now()->subDay()]);
    $quiet = Tag::factory()->create(['name' => 'Quiet']);
    Note::factory()->count(3)->create()->each(fn ($n) => $n->tags()->attach($busy->id, ['related_type' => 'note']));
    Note::factory()->create()->tags()->attach($quiet->id, ['related_type' => 'note']);

    $this->get(route('tags.index', ['order_by' => 'notes_count', 'order_direction' => 'desc']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('tags/index')
            ->where('tags.0.id', $busy->id)
            ->where('tags.0.notes_count', 3)
            ->where('tags.1.id', $quiet->id));
});

test('the manager lists the most used tags first by default', function () {
    $busy = Tag::factory()->create(['created_at' => now()->subDay()]);
    Tag::factory()->create();
    Note::factory()->count(2)->create()->each(fn ($n) => $n->tags()->attach($busy->id, ['related_type' => 'note']));

    $this->get(route('tags.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('tags.0.id', $busy->id)
            ->where('filters.order_by', 'notes_count')
            ->where('filters.order_direction', 'desc'));
});

test('an invalid sort direction falls back instead of failing', function () {
    $this->get(route('tags.index', ['order_by' => 'name', 'order_direction' => 'sideways']))->assertOk();
});
