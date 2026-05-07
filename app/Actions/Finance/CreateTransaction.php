<?php

namespace App\Actions\Finance;

use App\Models\TaggableRelation;
use App\Models\Transaction;
use Illuminate\Support\Str;

class CreateTransaction
{
    public function execute(array $validated): Transaction
    {
        $transaction = new Transaction;
        $transaction->id = Str::uuid()->toString();
        $transaction->type = $validated['type'];
        $transaction->amount = $validated['amount'];
        $transaction->description = $validated['description'] ?? null;
        $transaction->transaction_date = $validated['transaction_date'] ?? now();
        $transaction->save();

        if (isset($validated['tag_ids'])) {
            $this->syncTags($transaction->id, $validated['tag_ids']);
        }

        (new RecalculateFinanceSummary)->execute();

        return $transaction->load(['tags']);
    }

    protected function syncTags(string $transactionId, array $tagIds): void
    {
        foreach ($tagIds as $tagId) {
            TaggableRelation::create([
                'tag_id' => $tagId,
                'related_type' => 'transaction',
                'related_id' => $transactionId,
                'created_at' => now(),
            ]);
        }
    }
}
