<?php

namespace App\Actions\Note;

use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class GetNotes
{
    /**
     * Get paginated notes with filters
     */
    public function execute(Request $request, ?\App\Models\User $user = null): LengthAwarePaginator
    {
        $isAdmin = $user && $user->is_admin;

        $query = Note::query()->with(['tags', 'files']);

        // Access Control: Non-admin users can only see public notes
        if (!$isAdmin) {
            $query->where('is_public', true);
        }

        // Search in name, link, or description
        if ($request->has('search')) {
            $searchTerm = '%' . strtolower($request->input('search')) . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', $searchTerm)
                    ->orWhere('link', 'like', $searchTerm)
                    ->orWhere('description', 'like', $searchTerm);
            });
        }

        // Filter by is_favorite (public filter)
        if ($request->has('is_favorite')) {
            $query->where('is_favorite', $request->boolean('is_favorite'));
        }

        // Filter by tag_id (legacy, for backward compatibility)
        if ($request->has('tag')) {
            $query->whereHas('tags', fn($q) => $q->where('tags.id', $request->input('tag')));
        }

        // Admin-only filters: include_tags
        if ($isAdmin && $request->has('include_tags')) {
            $includeTags = explode(',', $request->input('include_tags'));
            $query->whereHas('tags', function ($q) use ($includeTags) {
                $q->whereIn('tags.id', $includeTags);
            });
        }

        // Admin-only filters: exclude_tags
        if ($isAdmin && $request->has('exclude_tags')) {
            $excludeTags = explode(',', $request->input('exclude_tags'));
            $query->whereDoesntHave('tags', function ($q) use ($excludeTags) {
                $q->whereIn('tags.id', $excludeTags);
            });
        }

        // Sorting
        $sortBy = $request->input('sort_by', 'updated_at');
        $sortOrder = $request->input('sort_order', 'desc');
        if (in_array($sortBy, ['created_at', 'updated_at', 'name'])) {
            $query->orderBy($sortBy, $sortOrder);
        } else {
            $query->orderBy('updated_at', 'desc');
        }

        return $query->paginate($request->input('limit', 10));
    }
}
