<?php

use App\Models\Note;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

// Helper function to check if S3 is NOT configured (returns true to skip)
$skipWithoutS3 = fn () => empty(config('filesystems.disks.s3.key')) ||
                       empty(config('filesystems.disks.s3.secret')) ||
                       empty(config('filesystems.disks.s3.bucket'));

test('can list notes', function () {
    Note::factory()->count(3)->create();

    $response = actingAs(User::factory()->create())
        ->get(route('api.notes.index'))
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.notes', fn ($notes) => is_array($notes) && count($notes) === 3);
})->skip($skipWithoutS3, 'S3 not configured - presigned URL generation will fail');

test('can create note', function () {
    Queue::fake();

    $user = User::factory()->create();

    // Create tags first
    $workTag = Tag::factory()->create(['tag' => 'work', 'name' => 'Work Tasks']);
    $urgentTag = Tag::factory()->create(['tag' => 'urgent', 'name' => 'Urgent']);

    $response = actingAs($user)
        ->post(route('api.notes.store'), [
            'name' => 'Test Note',
            'link' => 'https://example.com',
            'description' => 'Test description',
            'is_public' => true,
            'is_favorite' => false,
            'tag_ids' => [$workTag->id, $urgentTag->id],
        ])
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.name', 'Test Note')
        ->assertJsonPath('data.link', 'https://example.com')
        ->assertJsonPath('data.is_public', true)
        ->assertJsonPath('data.is_favorite', false);

    // Check tags regardless of order
    $data = $response->json('data');
    $tags = collect($data['tags'])->pluck('tag')->sort()->values()->all();
    expect($tags)->toBe(['urgent', 'work']);

    $this->assertDatabaseHas('taggable_relations', [
        'tag_id' => $workTag->id,
    ]);
    $this->assertDatabaseHas('taggable_relations', [
        'tag_id' => $urgentTag->id,
    ]);
})->skip($skipWithoutS3, 'S3 not configured - presigned URL generation will fail');

test('can show single note', function () {
    $user = User::factory()->create();
    $note = Note::factory()->create([
        'name' => 'Show Note',
    ]);

    actingAs($user)
        ->get(route('api.notes.show', $note))
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.id', $note->id)
        ->assertJsonPath('data.name', 'Show Note');
})->skip($skipWithoutS3, 'S3 not configured - presigned URL generation will fail');

test('show note includes summarize_status field', function () {
    // File-less note => attachPresignedUrls no-ops => no S3 needed.
    $note = Note::factory()->create([
        'link' => 'https://example.com',
        'link_summarize' => null,
    ]);

    actingAs(User::factory()->create())
        ->get(route('api.notes.show', $note))
        ->assertOk()
        ->assertJsonPath('data.summarize_status', 'idle');
});

test('can update note', function () {
    $user = User::factory()->create();
    $note = Note::factory()->create([
        'name' => 'Old Name',
        'is_public' => false,
    ]);

    actingAs($user)
        ->put(route('api.notes.update', $note), [
            'name' => 'Updated Name',
            'is_public' => true,
        ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.name', 'Updated Name')
        ->assertJsonPath('data.is_public', true);

    expect($note->fresh()->name)->toBe('Updated Name');
    expect($note->fresh()->is_public)->toBeTrue();
})->skip($skipWithoutS3, 'S3 not configured - presigned URL generation will fail');

test('can delete note', function () {
    $user = User::factory()->create();
    $note = Note::factory()->create();

    actingAs($user)
        ->delete(route('api.notes.destroy', $note))
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.deleted', true);

    expect($note->fresh()->deleted_at)->not->toBeNull();
});

test('guests only see public notes on index', function () {
    Note::factory()->create(['is_public' => true]);
    Note::factory()->create(['is_public' => false]);

    $notes = get(route('api.notes.index'))
        ->assertOk()
        ->json('data.notes');

    expect($notes)->toHaveCount(1);
    expect($notes[0]['is_public'])->toBeTrue();
});

test('requires authentication for store', function () {
    post(route('api.notes.store'), [
        'name' => 'Test',
    ])
        ->assertUnauthorized();
});

test('guests cannot view private notes', function () {
    $note = Note::factory()->create(['is_public' => false]);

    get(route('api.notes.show', $note))
        ->assertForbidden();
});

test('requires authentication for update', function () {
    $note = Note::factory()->create();

    put(route('api.notes.update', $note), [
        'name' => 'Updated',
    ])
        ->assertUnauthorized();
});

test('requires authentication for destroy', function () {
    $note = Note::factory()->create();

    delete(route('api.notes.destroy', $note))
        ->assertUnauthorized();
});

test('validates required fields on store', function () {
    $user = User::factory()->create();

    actingAs($user)
        ->post(route('api.notes.store'), [])
        ->assertStatus(302);
});

test('can filter notes by search', function () {
    Note::factory()->create(['name' => 'Apple Pie']);
    Note::factory()->create(['name' => 'Banana Bread']);
    Note::factory()->create(['name' => 'Cherry Tart']);

    $user = User::factory()->create();

    $response = actingAs($user)
        ->get(route('api.notes.index', ['search' => 'apple']))
        ->assertOk()
        ->assertJsonPath('success', true);

    $notes = $response->json('data.notes');
    expect($notes)->toHaveCount(1);
    expect($notes[0]['name'])->toBe('Apple Pie');
})->skip($skipWithoutS3, 'S3 not configured - presigned URL generation will fail');

test('can filter notes by is_public', function () {
    Note::factory()->create(['is_public' => true]);
    Note::factory()->create(['is_public' => false]);

    $user = User::factory()->create();

    $response = actingAs($user)
        ->get(route('api.notes.index', ['is_public' => 'true']))
        ->assertOk()
        ->assertJsonPath('success', true);

    $notes = $response->json('data.notes');
    expect($notes)->toHaveCount(1);
    expect($notes[0]['is_public'])->toBeTrue();
})->skip($skipWithoutS3, 'S3 not configured - presigned URL generation will fail');

test('can filter notes by is_favorite', function () {
    Note::factory()->create(['is_favorite' => true]);
    Note::factory()->create(['is_favorite' => false]);

    $user = User::factory()->create();

    $response = actingAs($user)
        ->get(route('api.notes.index', ['is_favorite' => 'true']))
        ->assertOk()
        ->assertJsonPath('success', true);

    $notes = $response->json('data.notes');
    expect($notes)->toHaveCount(1);
    expect($notes[0]['is_favorite'])->toBeTrue();
})->skip($skipWithoutS3, 'S3 not configured - presigned URL generation will fail');

test('can filter notes by is_pinned', function () {
    Note::factory()->create(['is_pinned' => true]);
    Note::factory()->create(['is_pinned' => false]);

    $user = User::factory()->create();

    $response = actingAs($user)
        ->get(route('api.notes.index', ['is_pinned' => 'true']))
        ->assertOk()
        ->assertJsonPath('success', true);

    $notes = $response->json('data.notes');
    expect($notes)->toHaveCount(1);
    expect($notes[0]['is_pinned'])->toBeTrue();
})->skip($skipWithoutS3, 'S3 not configured - presigned URL generation will fail');

test('lists pinned notes first regardless of created_at', function () {
    // Older note that is pinned should sort above a newer unpinned note.
    Note::factory()->create(['name' => 'Pinned', 'is_pinned' => true, 'created_at' => now()->subDay()]);
    Note::factory()->create(['name' => 'Unpinned', 'is_pinned' => false, 'created_at' => now()]);

    $user = User::factory()->create();

    $response = actingAs($user)
        ->get(route('api.notes.index'))
        ->assertOk()
        ->assertJsonPath('success', true);

    $notes = $response->json('data.notes');
    expect($notes)->toHaveCount(2);
    expect($notes[0]['name'])->toBe('Pinned');
    expect($notes[0]['is_pinned'])->toBeTrue();
    expect($notes[1]['name'])->toBe('Unpinned');
})->skip($skipWithoutS3, 'S3 not configured - presigned URL generation will fail');

test('can toggle pin on a note', function () {
    $user = User::factory()->create();
    $note = Note::factory()->create(['is_pinned' => false]);

    actingAs($user)
        ->patch(route('api.notes.toggle-pin', $note))
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.is_pinned', true);

    expect($note->fresh()->is_pinned)->toBeTrue();

    // Toggle back off
    actingAs($user)
        ->patch(route('api.notes.toggle-pin', $note))
        ->assertOk()
        ->assertJsonPath('data.is_pinned', false);

    expect($note->fresh()->is_pinned)->toBeFalse();
});

test('can create note with files', function () {
    $user = User::factory()->create();

    $file = UploadedFile::fake()->create('document.pdf', 1000);

    $response = actingAs($user)
        ->post(route('api.notes.store'), [
            'name' => 'Test Note with File',
            'files' => [$file],
        ])
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.name', 'Test Note with File');

    $data = $response->json('data');
    expect($data['files'])->toHaveCount(1);
    expect($data['files'][0]['original_name'])->toBe('document.pdf');
    expect($data['files'][0]['presigned_url'])->not->toBeNull();
})->skip($skipWithoutS3, 'S3 not configured');

test('can update note with new files', function () {
    $user = User::factory()->create();
    $note = Note::factory()->create();

    $newFile = UploadedFile::fake()->create('new-document.pdf', 500);

    $response = actingAs($user)
        ->put(route('api.notes.update', $note), [
            'name' => 'Updated Note with Files',
            'files' => [$newFile],
        ])
        ->assertOk()
        ->assertJsonPath('success', true);

    $data = $response->json('data');
    expect($data['files'])->toHaveCount(1);
    expect($data['files'][0]['original_name'])->toBe('new-document.pdf');
})->skip($skipWithoutS3, 'S3 not configured');

test('can delete files from note', function () {
    $user = User::factory()->create();

    // Create a note with a file
    $file = UploadedFile::fake()->create('to-delete.pdf', 200);
    $response = actingAs($user)
        ->post(route('api.notes.store'), [
            'name' => 'Note with File to Delete',
            'files' => [$file],
        ])
        ->assertCreated();

    $data = $response->json('data');
    $note = Note::find($data['id']);

    expect($note->files)->toHaveCount(1);

    $fileId = $note->files->first()->id;

    // Update note with delete_file_ids
    actingAs($user)
        ->put(route('api.notes.update', $note), [
            'delete_file_ids' => [$fileId],
        ])
        ->assertOk();

    $note->refresh();
    expect($note->files)->toHaveCount(0);
})->skip($skipWithoutS3, 'S3 not configured');
