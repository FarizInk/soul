<?php

namespace App\Actions\Finance;

use App\Models\Transaction;
use Illuminate\Http\Request;

class GetSummary
{
    public function execute(Request $request): array
    {
        $query = Transaction::query();

        if ($request->has('from')) {
            $query->where('transaction_date', '>=', $request->input('from'));
        }

        if ($request->has('to')) {
            $query->where('transaction_date', '<=', $request->input('to'));
        }

        $totalIncome = (clone $query)->where('type', 'income')->sum('amount');
        $totalExpense = (clone $query)->where('type', 'expense')->sum('amount');
        $balance = $totalIncome - $totalExpense;

        return [
            'total_income' => (int) $totalIncome,
            'total_expense' => (int) $totalExpense,
            'balance' => (int) $balance,
        ];
    }
}
