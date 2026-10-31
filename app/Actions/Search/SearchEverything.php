<?php

namespace App\Actions\Search;

use App\Models\Note;
use App\Models\Tag;
use App\Models\Transaction;
use Illuminate\Support\Str;

/**
 * One query across notes, tags and transactions for the command palette.
 * Each result carries just enough to render a preview without another request.
 */
class SearchEverything
{
    public const SCOPES = ['all', 'notes', 'tags', 'money'];

    /**
     * @return array{notes: list<array<string, mixed>>, tags: list<array<string, mixed>>, transactions: list<array<string, mixed>>}
     */
    public function execute(string $query, string $scope = 'all'): array
    {
        $query = trim($query);
        $scope = in_array($scope, self::SCOPES, true) ? $scope : 'all';
        $like = '%'.addcslashes($query, '%_\\').'%';
        $wants = fn (string $s) => $scope === 'all' || $scope === $s;

        return [
            'notes' => $wants('notes') && $query !== '' ? $this->notes($like, $scope === 'notes' ? 12 : 6) : [],
            'tags' => $wants('tags') ? $this->tags($query, $like, $scope === 'tags' ? 12 : 4) : [],
            'transactions' => $wants('money') && $query !== '' ? $this->transactions($like, $scope === 'money' ? 12 : 4) : [],
        ];
    }

    private function notes(string $like, int $limit): array
    {
        return Note::query()
            ->with('tags:id,name,color')
            ->where(fn ($q) => $q->whereRaw("name like ? escape '\\'", [$like])->orWhereRaw("description like ? escape '\\'", [$like])->orWhereRaw("link like ? escape '\\'", [$like]))
            ->orderByRaw("case when name like ? escape '\\' then 0 else 1 end", [$like])
            ->latest('updated_at')
            ->limit($limit)
            ->get()
            ->map(fn (Note $n) => [
                'id' => $n->id,
                'name' => $n->name,
                'link' => $n->link,
                'excerpt' => Str::limit(trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(str_replace(['</p>', '<br>'], ' ', (string) $n->description))))), 220),
                'is_public' => (bool) $n->is_public,
                'is_pinned' => (bool) $n->is_pinned,
                'updated' => $n->updated_at?->diffForHumans(),
                'tags' => $n->tags->map(fn (Tag $t) => ['name' => $t->name, 'color' => $t->color])->values()->all(),
            ])
            ->values()
            ->all();
    }

    private function tags(string $query, string $like, int $limit): array
    {
        return Tag::query()
            ->withCount('notes')
            ->when($query !== '', fn ($q) => $q->where(fn ($w) => $w->whereRaw("name like ? escape '\\'", [$like])->orWhereRaw("tag like ? escape '\\'", [$like])))
            ->orderByDesc('notes_count')
            ->limit($limit)
            ->get()
            ->map(fn (Tag $t) => ['id' => $t->id, 'name' => $t->name, 'color' => $t->color, 'notes_count' => $t->notes_count])
            ->values()
            ->all();
    }

    private function transactions(string $like, int $limit): array
    {
        return Transaction::query()
            ->whereRaw("description like ? escape '\\'", [$like])
            ->latest('transaction_date')
            ->limit($limit)
            ->get()
            ->map(fn (Transaction $t) => [
                'id' => $t->id,
                'type' => $t->type,
                'amount' => $t->amount,
                'description' => $t->description,
                'date' => $t->transaction_date?->toDateString(),
            ])
            ->values()
            ->all();
    }
}
