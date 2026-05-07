<?php

namespace App\Actions\Finance;

use App\Models\Transaction;

class RestoreTransaction
{
    public function execute(string $transactionId): Transaction
    {
        $transaction = Transaction::onlyTrashed()->findOrFail($transactionId);
        $transaction->restore();

        (new RecalculateFinanceSummary)->execute();

        return $transaction->load(['tags']);
    }
}
