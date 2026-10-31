<?php

namespace App\Http\Controllers\Web;

use App\Actions\Finance as FinanceActions;
use App\Http\Controllers\Controller;
use App\Models\Tag;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FinanceController extends Controller
{
    public function index(Request $request): Response
    {
        $request->mergeIfMissing(['limit' => 50]);
        // The ledger opens on the current month; ?all=1 shows every transaction.
        if (! $request->boolean('all') && ! $request->filled('from') && ! $request->filled('to')) {
            $request->merge(['from' => now()->startOfMonth()->toDateString(), 'to' => now()->endOfMonth()->toDateString()]);
        }
        $transactions = (new FinanceActions\GetTransactions)->execute($request);
        $summary = (new FinanceActions\GetSummary)->execute();

        $editing = $request->filled('edit')
            ? Transaction::with('tags')->find($request->input('edit'))
            : null;

        return Inertia::render('finance/index', [
            'transactions' => $transactions->items(),
            'pagination' => [
                'page' => $transactions->currentPage(),
                'limit' => $transactions->perPage(),
                'total' => $transactions->total(),
                'totalPages' => $transactions->lastPage(),
            ],
            'summary' => $summary,
            'period' => $this->periodTotals($request),
            'filters' => $request->only(['type', 'search', 'tag', 'from', 'to', 'all']),
            'allTags' => Tag::select(['id', 'tag', 'name', 'color'])->orderBy('name')->get(),
            'editing' => $editing,
        ]);
    }

    /**
     * Income/expense totals for the selected period (ignores the type tab, so
     * switching tabs never changes the totals).
     *
     * @return array{income: int, expense: int, count: int}
     */
    private function periodTotals(Request $request): array
    {
        $query = Transaction::query()
            ->when($request->filled('from'), fn ($q) => $q->whereDate('transaction_date', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('transaction_date', '<=', $request->input('to')))
            ->when($request->filled('search'), fn ($q) => $q->where('description', 'like', '%'.$request->input('search').'%'))
            ->when($request->filled('tag'), fn ($q) => $q->whereHas('tags', fn ($t) => $t->where('tags.id', $request->input('tag'))));

        return [
            'income' => (int) (clone $query)->where('type', 'income')->sum('amount'),
            'expense' => (int) (clone $query)->where('type', 'expense')->sum('amount'),
            'count' => (clone $query)->count(),
        ];
    }

    /** Transactions are created in a modal on the ledger. */
    public function create(): RedirectResponse
    {
        return redirect()->route('finance.index', ['new' => 1]);
    }

    public function store(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $validated = $request->validate([
            'type' => ['required', 'in:income,expense'],
            'amount' => ['required', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:1000'],
            'transaction_date' => ['nullable', 'date'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['string'],
        ]);

        (new FinanceActions\CreateTransaction)->execute($validated);

        return redirect()->back()->with('success', 'Transaction added.');
    }

    /** Transactions open in the edit modal on the ledger. */
    public function show(Transaction $transaction): RedirectResponse
    {
        return redirect()->route('finance.index', ['edit' => $transaction->id]);
    }

    public function edit(Transaction $transaction): RedirectResponse
    {
        return redirect()->route('finance.index', ['edit' => $transaction->id]);
    }

    public function update(Request $request, Transaction $transaction): \Symfony\Component\HttpFoundation\Response
    {
        $validated = $request->validate([
            'type' => ['nullable', 'in:income,expense'],
            'amount' => ['nullable', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:1000'],
            'transaction_date' => ['nullable', 'date'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['string'],
        ]);

        (new FinanceActions\UpdateTransaction)->execute($transaction, $validated);

        return redirect()->back()->with('success', 'Transaction saved.');
    }

    public function destroy(Transaction $transaction): \Symfony\Component\HttpFoundation\Response
    {
        (new FinanceActions\DeleteTransaction)->execute($transaction);

        return redirect()->back()->with('success', 'Transaction deleted.');
    }
}
