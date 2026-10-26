<?php

use App\Models\Note;
use App\Models\Tag;
use App\Models\Transaction;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\postJson;

test('deleting a tag from the web app soft deletes it', function () {
    $tag = Tag::factory()->create(['tag' => 'web-delete']);

    actingAs(User::factory()->create())
        ->delete(route('tags.destroy', $tag))
        ->assertRedirect();

    expect($tag->fresh()->deleted_at)->not->toBeNull();
});

test('models generate their own ids when created directly', function () {
    expect(Tag::create(['tag' => 'no-id', 'name' => 'No Id'])->id)->not->toBeEmpty()
        ->and(Note::create(['name' => 'No Id'])->id)->not->toBeEmpty()
        ->and(Transaction::create([
            'type' => 'expense',
            'amount' => 1000,
            'transaction_date' => now(),
        ])->id)->not->toBeEmpty();
});

test('finance show redirects to the edit page', function () {
    $transaction = Transaction::create([
        'type' => 'income',
        'amount' => 5000,
        'transaction_date' => now(),
    ]);

    actingAs(User::factory()->create())
        ->get(route('finance.show', $transaction))
        ->assertRedirect(route('finance.edit', $transaction));
});

test('api logout revokes the sanctum token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test')->plainTextToken;

    postJson(route('api.logout'), [], ['Authorization' => "Bearer {$token}"])
        ->assertOk();

    expect($user->tokens()->count())->toBe(0);
});
