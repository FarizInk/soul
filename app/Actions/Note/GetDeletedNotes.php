<?php

namespace App\Actions\Note;

use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class GetDeletedNotes
{
    /**
     * Get paginated deleted (trashed) notes
     */
    public function execute(Request $request): LengthAwarePaginator
    {
        $query = Note::onlyTrashed()->with(['tags']);

        // Search in deleted notes
        if ($request->has('search')) {
            $searchTerm = '%' . strtolower($request->input('search')) . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', $searchTerm)
                    ->orWhere('link', 'like', $searchTerm)
                    ->orWhere('description', 'like', $searchTerm);
            });
        }

        // Filter by single tag_id
        if ($request->has('tag')) {
            $query->whereHas('tags', fn($q) => $q->where('tags.id', $request->input('tag')));
        }

        return $query->orderBy('deleted_at', 'desc')
            ->paginate($request->input('limit', 10));
    }
}
