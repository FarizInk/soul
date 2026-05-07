<?php

namespace App\Actions\Finance;

use App\Jobs\RecalculateFinanceSummaryJob;
use App\Models\Metadata;
use App\Models\Transaction;

class RecalculateFinanceSummary
{
    public function execute(): array
    {
        $result = Transaction::query()
            ->selectRaw("
                SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as total_income,
                SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as total_expense
            ")
            ->first();

        $totalIncome = (int) $result->total_income;
        $totalExpense = (int) $result->total_expense;
        $balance = $totalIncome - $totalExpense;

        $data = [
            'total_income' => $totalIncome,
            'total_expense' => $totalExpense,
            'balance' => $balance,
        ];

        Metadata::createOrUpdate('finance_summary', $data);

        return $data;
    }

    public function dispatch(): void
    {
        RecalculateFinanceSummaryJob::dispatch();
    }
}
