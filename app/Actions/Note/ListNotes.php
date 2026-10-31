<?php

namespace App\Actions\Note;

use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The notebook list: search, visibility/favorite/tag filters and sorting.
 * Pinned notes always float to the top. Shared by the notebook index and the
 * open-note view so the list never changes when a note is opened.
 */
class ListNotes
{
    public const PER_PAGE = 30;

    public const SORTABLE = ['created_at', 'updated_at', 'name'];

    public function execute(Request $request): LengthAwarePaginator
    {
        $query = Note::query()->with(['tags']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->has('is_public')) {
            $query->where('is_public', $request->input('is_public') === 'true');
        }
        if ($request->has('is_favorite')) {
            $query->where('is_favorite', $request->input('is_favorite') === 'true');
        }
        if ($tagId = $request->input('tag')) {
            $query->whereHas('tags', fn ($q) => $q->where('tags.id', $tagId));
        }

        $query->orderBy('is_pinned', 'desc');

        [$sortBy, $sortOrder] = $this->sort($request);
        $query->orderBy($sortBy, $sortOrder);

        return $query->paginate(self::PER_PAGE)->withQueryString();
    }

    /** @return array{0: string, 1: string} */
    public function sort(Request $request): array
    {
        $sortBy = $request->input('sort_by', 'created_at');
        $sortOrder = $request->input('sort_order') === 'asc' ? 'asc' : 'desc';

        return in_array($sortBy, self::SORTABLE, true) ? [$sortBy, $sortOrder] : ['created_at', 'desc'];
    }
}
