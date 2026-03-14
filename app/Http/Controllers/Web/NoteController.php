<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Note;
use App\Models\TaggableRelation;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class NoteController extends Controller
{
    public function index(Request $request): \Inertia\Response
    {
        $query = Note::query()
            ->with(['tags'])
            ->when($request->has('search'), fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->when($request->has('is_public'), fn ($query, $isPublic) => $query->where('is_public', $isPublic === 'true'))
            ->when($request->has('is_favorite'), fn ($query, $isFavorite) => $query->where('is_favorite', $isFavorite === 'true'));

        // Handle sorting
        $sortBy = $request->input('sort_by', 'updated_at');
        $sortOrder = $request->input('sort_order', 'desc');
        if (in_array($sortBy, ['created_at', 'updated_at'])) {
            $query->orderBy($sortBy, $sortOrder);
        } else {
            $query->orderBy('updated_at', 'desc');
        }

        $notes = $query->paginate(10);

        return Inertia::render('notes/index', [
            'notes' => $notes->items(),
            'pagination' => [
                'page' => $notes->currentPage(),
                'limit' => $notes->perPage(),
                'total' => $notes->total(),
                'totalPages' => $notes->lastPage(),
            ],
        ]);
    }

    public function create(): \Inertia\Response
    {
        return Inertia::render('notes/create');
    }

    public function store(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'link' => ['nullable', 'url', 'max:2048'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_public' => ['boolean'],
            'is_favorite' => ['boolean'],
            'tag_ids' => ['array', 'array'],
        ]);

        $note = Note::query()->create([
            'id' => Str::uuid()->toString(),
            'name' => $validated['name'],
            'link' => $validated['link'],
            'description' => $validated['description'],
            'is_public' => $validated['is_public'] ?? false,
            'is_favorite' => $validated['is_favorite'] ?? false,
        ]);

        // Handle tags with manual sync
        if ($request->has('tag_ids')) {
            // Remove existing tags
            TaggableRelation::where('related_type', 'note')
                ->where('related_id', $note->id)
                ->delete();

            // Add new tags
            foreach ($validated['tag_ids'] as $tagId) {
                TaggableRelation::create([
                    'tag_id' => $tagId,
                    'related_type' => 'note',
                    'related_id' => $note->id,
                    'created_at' => now(),
                ]);
            }
        }

        return redirect()->route('notes.index')->with('success', 'Note created successfully.');
    }

    public function show(Note $note): \Inertia\Response
    {
        $note->load(['tags', 'files']);

        return Inertia::render('notes/show', [
            'note' => $note,
        ]);
    }

    public function edit(Note $note): \Inertia\Response
    {
        $note->load(['tags']);

        return Inertia::render('notes/edit', [
            'note' => $note,
        ]);
    }

    public function update(Request $request, Note $note): \Symfony\Component\HttpFoundation\Response
    {
        $validated = $request->validate([
            'name' => ['string', 'max:255'],
            'link' => ['nullable', 'url', 'max:2048'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_public' => ['boolean'],
            'is_favorite' => ['boolean'],
            'tag_ids' => ['array', 'array'],
        ]);

        $note->update([
            'name' => $validated['name'] ?? $note->name,
            'link' => $validated['link'] ?? $note->link,
            'description' => $validated['description'] ?? $note->description,
            'is_public' => $validated['is_public'] ?? $note->is_public,
            'is_favorite' => $validated['is_favorite'] ?? $note->is_favorite,
        ]);

        // Handle tags with manual sync
        if ($request->has('tag_ids')) {
            // Remove existing tags
            TaggableRelation::where('related_type', 'note')
                ->where('related_id', $note->id)
                ->delete();

            // Add new tags
            foreach ($validated['tag_ids'] as $tagId) {
                TaggableRelation::create([
                    'tag_id' => $tagId,
                    'related_type' => 'note',
                    'related_id' => $note->id,
                    'created_at' => now(),
                ]);
            }
        }

        return redirect()->route('notes.index')->with('success', 'Note updated successfully.');
    }

    public function destroy(Note $note): \Symfony\Component\HttpFoundation\Response
    {
        $note->delete();

        return redirect()->route('notes.index')->with('success', 'Note deleted successfully.');
    }
}
