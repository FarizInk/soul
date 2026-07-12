<?php

namespace App\Http\Controllers\Web;

use App\Actions\Note as NoteActions;
use App\Actions\Note\FileHelper;
use App\Http\Controllers\Controller;
use App\Jobs\SummarizeLinkJob;
use App\Models\Note;
use App\Models\Tag;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NoteController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Note::query()
            ->with(['tags']);

        // Search
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filters
        if ($request->has('is_public')) {
            $query->where('is_public', $request->input('is_public') === 'true');
        }
        if ($request->has('is_favorite')) {
            $query->where('is_favorite', $request->input('is_favorite') === 'true');
        }
        if ($tagId = $request->input('tag')) {
            $query->whereHas('tags', fn ($q) => $q->where('tags.id', $tagId));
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

        $notes = $query->paginate(12);

        return Inertia::render('notes/index', [
            'notes' => $notes->items(),
            'pagination' => [
                'page' => $notes->currentPage(),
                'limit' => $notes->perPage(),
                'total' => $notes->total(),
                'totalPages' => $notes->lastPage(),
            ],
            'filters' => [
                'search' => $request->input('search', ''),
                'is_public' => $request->input('is_public'),
                'is_favorite' => $request->input('is_favorite'),
                'tag' => $request->input('tag'),
                'sort_by' => $sortBy,
                'sort_order' => $sortOrder,
            ],
            'allTags' => Tag::select(['id', 'tag', 'name', 'color'])->get(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('notes/create', [
            'allTags' => Tag::select(['id', 'tag', 'name', 'color'])->get(),
        ]);
    }

    public function store(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'link' => ['nullable', 'url', 'max:2048'],
            'description' => ['nullable', 'string', 'max:10000'],
            'is_public' => ['nullable', 'boolean'],
            'is_favorite' => ['nullable', 'boolean'],
            'is_pinned' => ['nullable', 'boolean'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['string'],
        ]);

        (new NoteActions\CreateNote)->execute($request, $validated);

        return redirect()->route('notes.index')->with('success', 'Note created successfully.');
    }

    public function show(Note $note): Response
    {
        $note->load(['tags', 'files']);
        FileHelper::attachPresignedUrls($note->files);

        return Inertia::render('notes/show', [
            'note' => $note,
            'summarize_status' => (new NoteActions\GetNoteSummarizeStatus)->execute($note),
        ]);
    }

    public function edit(Note $note): Response
    {
        $note->load(['tags', 'files']);
        FileHelper::attachPresignedUrls($note->files);

        return Inertia::render('notes/edit', [
            'note' => $note,
            'allTags' => Tag::select(['id', 'tag', 'name', 'color'])->get(),
        ]);
    }

    public function update(Request $request, Note $note): \Symfony\Component\HttpFoundation\Response
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'link' => ['nullable', 'url', 'max:2048'],
            'description' => ['nullable', 'string', 'max:10000'],
            'is_public' => ['nullable', 'boolean'],
            'is_favorite' => ['nullable', 'boolean'],
            'is_pinned' => ['nullable', 'boolean'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['string'],
        ]);

        (new NoteActions\UpdateNote)->execute($note, $request, $validated);

        return redirect()->route('notes.index')->with('success', 'Note updated successfully.');
    }

    public function togglePin(Note $note): \Symfony\Component\HttpFoundation\Response
    {
        $note->update(['is_pinned' => ! $note->is_pinned]);

        return redirect()->back()->with(
            'success',
            $note->fresh()->is_pinned ? 'Note pinned.' : 'Note unpinned.'
        );
    }

    public function summarize(Note $note): \Symfony\Component\HttpFoundation\Response
    {
        if (! $note->link) {
            return redirect()->route('notes.show', $note)
                ->with('error', 'This note has no link to summarize.');
        }

        $status = (new NoteActions\GetNoteSummarizeStatus)->execute($note);

        if ($status === 'pending') {
            return redirect()->route('notes.show', $note)
                ->with('success', 'Summarization is already in progress.');
        }

        SummarizeLinkJob::dispatch($note->id, $note->link);

        return redirect()->route('notes.show', $note)
            ->with('success', 'Summarization started.');
    }

    public function destroy(Note $note): \Symfony\Component\HttpFoundation\Response
    {
        $note->delete();

        return redirect()->route('notes.index')->with('success', 'Note deleted successfully.');
    }
}
