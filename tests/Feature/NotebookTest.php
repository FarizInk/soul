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

test('the notebook index renders the list with no note open', function () {
    Note::factory()->count(3)->create();

    $this->get(route('notes.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notes/index')
            ->has('notes', 3)
            ->where('note', null)
            ->has('allTags'));
});

test('opening a note renders the notebook with that note and the list', function () {
    $notes = Note::factory()->count(2)->create();
    $open = $notes->first();

    $this->get(route('notes.show', $open))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notes/index')
            ->where('note.id', $open->id)
            ->has('note.tags')
            ->has('note.files')
            ->has('notes', 2)
            ->where('summarize_status', fn ($v) => in_array($v, [null, 'idle', 'pending', 'done'], true)));
});

test('the list keeps the active filters while a note is open', function () {
    $tag = Tag::factory()->create();
    $tagged = Note::factory()->create();
    $tagged->tags()->attach($tag->id, ['related_type' => 'note']);
    Note::factory()->create();

    $this->get(route('notes.show', $tagged).'?tag='.$tag->id)
        ->assertInertia(fn (Assert $page) => $page
            ->has('notes', 1)
            ->where('notes.0.id', $tagged->id)
            ->where('filters.tag', $tag->id));
});

test('creating a note opens it in the notebook', function () {
    $this->post(route('notes.store'), ['name' => 'Fresh thought'])
        ->assertRedirect(route('notes.show', Note::where('name', 'Fresh thought')->firstOrFail()));
});

test('saving a note returns to it in the notebook', function () {
    $note = Note::factory()->create();

    $this->put(route('notes.update', $note), ['name' => 'Renamed'])
        ->assertRedirect(route('notes.show', $note));
});
