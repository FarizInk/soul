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
        return Inertia::render('notes/index', $this->notebook($request, null));
    }

    /**
     * Props for the notebook page: the filtered list plus the open note (if any).
     *
     * @return array<string, mixed>
     */
    private function notebook(Request $request, ?Note $note): array
    {
        $list = new NoteActions\ListNotes;
        $notes = $list->execute($request);
        [$sortBy, $sortOrder] = $list->sort($request);

        return [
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
            'allTags' => Tag::select(['id', 'tag', 'name', 'color'])->orderBy('name')->get(),
            'note' => $note,
            'summarize_status' => $note ? (new NoteActions\GetNoteSummarizeStatus)->execute($note) : null,
        ];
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

        $note = (new NoteActions\CreateNote)->execute($request, $validated);

        return redirect()->route('notes.show', $note)->with('success', 'Note created.');
    }

    public function show(Request $request, Note $note): Response
    {
        $note->load(['tags', 'files']);
        FileHelper::attachPresignedUrls($note->files);

        return Inertia::render('notes/index', $this->notebook($request, $note));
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

        return redirect()->route('notes.show', $note)->with('success', 'Note saved.');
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
