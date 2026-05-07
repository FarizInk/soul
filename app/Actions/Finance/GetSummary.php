<?php

namespace App\Actions\Finance;

use App\Models\Metadata;

class GetSummary
{
    public function execute(): array
    {
        $metadata = Metadata::where('name', 'finance_summary')->first();

        if ($metadata) {
            return [
                'total_income' => (int) ($metadata->data['total_income'] ?? 0),
                'total_expense' => (int) ($metadata->data['total_expense'] ?? 0),
                'balance' => (int) ($metadata->data['balance'] ?? 0),
            ];
        }

        return (new RecalculateFinanceSummary)->execute();
    }
}
