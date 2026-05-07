<?php

namespace App\Http\Controllers\Api;

use App\Actions\Finance as FinanceActions;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinanceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $transactions = (new FinanceActions\GetTransactions)->execute($request);

        return response()->json([
            'success' => true,
            'data' => [
                'transactions' => $transactions->items(),
                'pagination' => [
                    'page' => $transactions->currentPage(),
                    'limit' => $transactions->perPage(),
                    'total' => $transactions->total(),
                    'totalPages' => $transactions->lastPage(),
                ],
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:income,expense'],
            'amount' => ['required', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:1000'],
            'transaction_date' => ['nullable', 'date'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['string'],
        ]);

        $transaction = (new FinanceActions\CreateTransaction)->execute($validated);

        return response()->json([
            'success' => true,
            'data' => $transaction->toArray(),
        ], 201);
    }

    public function show(Transaction $transaction): JsonResponse
    {
        $transaction->load(['tags']);

        return response()->json([
            'success' => true,
            'data' => $transaction->toArray(),
        ]);
    }

    public function update(Request $request, Transaction $transaction): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['nullable', 'in:income,expense'],
            'amount' => ['nullable', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:1000'],
            'transaction_date' => ['nullable', 'date'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['string'],
        ]);

        $transaction = (new FinanceActions\UpdateTransaction)->execute($transaction, $validated);

        return response()->json([
            'success' => true,
            'data' => $transaction->toArray(),
        ]);
    }

    public function destroy(Transaction $transaction): JsonResponse
    {
        (new FinanceActions\DeleteTransaction)->execute($transaction);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $transaction->id,
                'deleted' => true,
            ],
        ]);
    }

    public function deleted(Request $request): JsonResponse
    {
        $transactions = (new FinanceActions\GetDeletedTransactions)->execute($request);

        return response()->json([
            'success' => true,
            'data' => [
                'transactions' => $transactions->items(),
                'pagination' => [
                    'page' => $transactions->currentPage(),
                    'limit' => $transactions->perPage(),
                    'total' => $transactions->total(),
                    'totalPages' => $transactions->lastPage(),
                ],
            ],
        ]);
    }

    public function restore(string $transactionId): JsonResponse
    {
        $transaction = (new FinanceActions\RestoreTransaction)->execute($transactionId);

        return response()->json([
            'success' => true,
            'data' => $transaction->toArray(),
        ]);
    }

    public function summary(): JsonResponse
    {
        $summary = (new FinanceActions\GetSummary)->execute();

        return response()->json([
            'success' => true,
            'data' => $summary,
        ]);
    }

    public function recalculate(): JsonResponse
    {
        (new FinanceActions\RecalculateFinanceSummary)->dispatch();

        return response()->json([
            'success' => true,
            'message' => 'Recalculate job dispatched. Summary will be updated shortly.',
        ]);
    }
}
