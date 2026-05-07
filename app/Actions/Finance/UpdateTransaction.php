<?php

namespace App\Actions\Finance;

use App\Models\TaggableRelation;
use App\Models\Transaction;

class UpdateTransaction
{
    public function execute(Transaction $transaction, array $validated): Transaction
    {
        $transaction->update([
            'type' => $validated['type'] ?? $transaction->type,
            'amount' => $validated['amount'] ?? $transaction->amount,
            'description' => $validated['description'] ?? $transaction->description,
            'transaction_date' => $validated['transaction_date'] ?? $transaction->transaction_date,
        ]);

        if (isset($validated['tag_ids'])) {
            TaggableRelation::where('related_type', 'transaction')
                ->where('related_id', $transaction->id)
                ->delete();

            foreach ($validated['tag_ids'] as $tagId) {
                TaggableRelation::create([
                    'tag_id' => $tagId,
                    'related_type' => 'transaction',
                    'related_id' => $transaction->id,
                    'created_at' => now(),
                ]);
            }
        }

        (new RecalculateFinanceSummary)->execute();

        return $transaction->load(['tags']);
    }
}
