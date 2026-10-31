<?php

use App\Models\Note;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('the dashboard shows the latest notes and transactions', function () {
    $this->withoutVite();
    Note::factory()->count(7)->create();
    Transaction::create(['id' => (string) Str::uuid7(), 'type' => 'expense', 'amount' => 5000, 'description' => 'Coffee', 'transaction_date' => now()]);

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('recentNotes', 5)
            ->has('recentNotes.0.tags')
            ->has('recentTransactions', 1)
            ->where('recentTransactions.0.description', 'Coffee'));
});
