<?php

namespace App\Actions\Tag;

use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class GetTags
{
    /**
     * Get tags (paginated for API, collection for Web)
     */
    public function execute(Request $request, bool $paginate = true): LengthAwarePaginator|Collection
    {
        $query = Tag::withCount(['notes']);

        // Search
        if ($request->has('search')) {
            $searchTerm = '%'.$request->input('search').'%';
            $query->where('name', 'like', $searchTerm)
                ->orWhere('tag', 'like', $searchTerm);
        }

        // Ordering
        $orderBy = $request->input('order_by', 'created_at');
        $orderDirection = $request->input('order_direction') === 'asc' ? 'asc' : 'desc';
        if (in_array($orderBy, ['name', 'created_at', 'tag', 'notes_count'], true)) {
            $query->orderBy($orderBy, $orderDirection);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        if ($paginate) {
            return $query->paginate($request->input('limit', 10));
        }

        return $query->get();
    }
}
