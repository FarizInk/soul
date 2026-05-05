<?php

namespace App\Actions\Finance;

use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class GetTransactions
{
    public function execute(Request $request): LengthAwarePaginator
    {
        $query = Transaction::query()->with(['tags']);

        if ($request->has('type') && in_array($request->input('type'), ['income', 'expense'])) {
            $query->where('type', $request->input('type'));
        }

        if ($request->has('search')) {
            $searchTerm = '%'.strtolower($request->input('search')).'%';
            $query->where('description', 'like', $searchTerm);
        }

        if ($request->has('tag')) {
            $query->whereHas('tags', fn ($q) => $q->where('tags.id', $request->input('tag')));
        }

        if ($request->has('from')) {
            $query->where('transaction_date', '>=', $request->input('from'));
        }

        if ($request->has('to')) {
            $query->where('transaction_date', '<=', $request->input('to'));
        }

        $sortBy = $request->input('sort_by', 'transaction_date');
        $sortOrder = $request->input('sort_order', 'desc');
        if (in_array($sortBy, ['transaction_date', 'amount', 'created_at', 'updated_at'])) {
            $query->orderBy($sortBy, $sortOrder);
        } else {
            $query->orderBy('transaction_date', 'desc');
        }

        return $query->paginate($request->input('limit', 10));
    }
}
