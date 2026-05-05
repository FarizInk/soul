<?php

namespace App\Actions\Finance;

use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class GetDeletedTransactions
{
    public function execute(Request $request): LengthAwarePaginator
    {
        return Transaction::onlyTrashed()
            ->with(['tags'])
            ->orderBy('deleted_at', 'desc')
            ->paginate($request->input('limit', 10));
    }
}
