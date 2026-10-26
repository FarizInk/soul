<?php

namespace App\Http\Controllers\Web;

use App\Actions\Finance as FinanceActions;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FinanceController extends Controller
{
    public function index(Request $request): Response
    {
        $transactions = (new FinanceActions\GetTransactions)->execute($request);
        $summary = (new FinanceActions\GetSummary)->execute();

        return Inertia::render('finance/index', [
            'transactions' => $transactions->items(),
            'pagination' => [
                'page' => $transactions->currentPage(),
                'limit' => $transactions->perPage(),
                'total' => $transactions->total(),
                'totalPages' => $transactions->lastPage(),
            ],
            'summary' => $summary,
            'filters' => $request->only(['type', 'search', 'tag', 'from', 'to']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('finance/create');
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

        return redirect()->route('finance.index')->with('success', 'Transaction created successfully.');
    }

    public function show(Transaction $transaction): RedirectResponse
    {
        // There is no dedicated detail page; the edit page shows the full transaction.
        return redirect()->route('finance.edit', $transaction);
    }

    public function edit(Transaction $transaction): Response
    {
        $transaction->load(['tags']);

        return Inertia::render('finance/edit', [
            'transaction' => $transaction,
        ]);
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

        return redirect()->route('finance.index')->with('success', 'Transaction updated successfully.');
    }

    public function destroy(Transaction $transaction): \Symfony\Component\HttpFoundation\Response
    {
        (new FinanceActions\DeleteTransaction)->execute($transaction);

        return redirect()->route('finance.index')->with('success', 'Transaction deleted successfully.');
    }
}
