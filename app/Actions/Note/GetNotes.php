<?php

namespace App\Actions\Note;

use App\Models\Note;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class GetNotes
{
    /**
     * Get paginated notes with filters
     */
    public function execute(Request $request, ?User $user = null): LengthAwarePaginator
    {
        $isAuthenticated = $user !== null;

        $query = Note::query()->with(['tags', 'files']);

        // Access Control: Unauthenticated users can only see public notes
        if (! $isAuthenticated) {
            $query->where('is_public', true);
        }

        // Search in name, link, or description
        if ($request->has('search')) {
            $searchTerm = '%'.strtolower($request->input('search')).'%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', $searchTerm)
                    ->orWhere('link', 'like', $searchTerm)
                    ->orWhere('description', 'like', $searchTerm);
            });
        }

        // Filter by is_public (guests are already restricted to public notes above)
        if ($isAuthenticated && $request->has('is_public')) {
            $query->where('is_public', $request->boolean('is_public'));
        }

        // Filter by is_favorite
        if ($request->has('is_favorite')) {
            $query->where('is_favorite', $request->boolean('is_favorite'));
        }

        // Filter by is_pinned
        if ($request->has('is_pinned')) {
            $query->where('is_pinned', $request->boolean('is_pinned'));
        }

        // Filter by tag
        if ($request->has('tag')) {
            $query->whereHas('tags', fn ($q) => $q->where('tags.id', $request->input('tag')));
        }

        // Authenticated-only filters: include_tags
        if ($isAuthenticated && $request->has('include_tags')) {
            $includeTags = explode(',', $request->input('include_tags'));
            $query->whereHas('tags', function ($q) use ($includeTags) {
                $q->whereIn('tags.id', $includeTags);
            });
        }

        // Authenticated-only filters: exclude_tags
        if ($isAuthenticated && $request->has('exclude_tags')) {
            $excludeTags = explode(',', $request->input('exclude_tags'));
            $query->whereDoesntHave('tags', function ($q) use ($excludeTags) {
                $q->whereIn('tags.id', $excludeTags);
            });
        }

        // Sorting — pinned notes always float to the top, then the requested sort.
        $query->orderBy('is_pinned', 'desc');

        $sortBy = $request->input('sort_by', 'created_at');
        $sortOrder = $request->input('sort_order', 'desc');
        if (in_array($sortBy, ['created_at', 'updated_at', 'name'])) {
            $query->orderBy($sortBy, $sortOrder);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        return $query->paginate($request->input('limit', 10));
    }
}
