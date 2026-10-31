<?php

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->withoutVite();
    actingAs(User::factory()->create());
});

function tx(string $type, int $amount, string $date): Transaction
{
    return Transaction::create(['id' => (string) Str::uuid7(), 'type' => $type, 'amount' => $amount, 'description' => "$type $amount", 'transaction_date' => $date]);
}

test('the ledger totals the selected period', function () {
    tx('income', 300000, '2026-10-02');
    tx('expense', 50000, '2026-10-20');
    tx('expense', 999, '2026-09-30');

    $this->get(route('finance.index', ['from' => '2026-10-01', 'to' => '2026-10-31']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('finance/index')
            ->has('transactions', 2)
            ->where('period.income', 300000)
            ->where('period.expense', 50000)
            ->where('period.count', 2)
            ->has('summary.balance')
            ->has('allTags'));
});

test('the ledger opens a transaction for editing from the query', function () {
    $t = tx('expense', 12000, '2026-10-05');

    $this->get(route('finance.index', ['edit' => $t->id]))
        ->assertInertia(fn (Assert $page) => $page->where('editing.id', $t->id)->has('editing.tags'));
});

test('the old create, show and edit pages open the ledger modal', function () {
    $t = tx('income', 1000, '2026-10-05');

    $this->get(route('finance.create'))->assertRedirect(route('finance.index', ['new' => 1]));
    $this->get(route('finance.show', $t))->assertRedirect(route('finance.index', ['edit' => $t->id]));
    $this->get(route('finance.edit', $t))->assertRedirect(route('finance.index', ['edit' => $t->id]));
});

test('saving a transaction returns to the ledger view it came from', function () {
    $back = route('finance.index', ['from' => '2026-10-01', 'to' => '2026-10-31']);

    $this->from($back)->post(route('finance.store'), ['type' => 'expense', 'amount' => 25000, 'transaction_date' => '2026-10-10'])
        ->assertRedirect($back);
});

test('the ledger opens on the current month unless all time is asked for', function () {
    $this->travelTo('2026-10-15 10:00');
    tx('income', 1000, '2026-10-02');
    tx('income', 7000, '2026-08-02');

    $this->get(route('finance.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.from', '2026-10-01')
            ->where('filters.to', '2026-10-31')
            ->has('transactions', 1));

    $this->get(route('finance.index', ['all' => 1]))
        ->assertInertia(fn (Assert $page) => $page->has('transactions', 2)->where('filters.all', '1'));
});

test('the ledger includes transactions on the last day of the period', function () {
    tx('expense', 4200, '2026-10-31');

    $this->get(route('finance.index', ['from' => '2026-10-01', 'to' => '2026-10-31']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions', 1)
            ->where('period.expense', 4200)
            ->where('period.count', 1));
});
