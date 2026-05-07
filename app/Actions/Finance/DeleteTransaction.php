<?php

namespace App\Actions\Finance;

use App\Models\Transaction;

class DeleteTransaction
{
    public function execute(Transaction $transaction): bool
    {
        $deleted = $transaction->delete();

        (new RecalculateFinanceSummary)->execute();

        return $deleted;
    }
}
