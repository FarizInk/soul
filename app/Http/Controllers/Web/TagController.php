<?php

namespace App\Http\Controllers\Web;

use App\Actions\Tag as TagActions;
use App\Http\Controllers\Controller;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TagController extends Controller
{
    public function index(Request $request): Response
    {
        // The manager shows the most used tags first unless asked otherwise.
        $request->mergeIfMissing(['order_by' => 'notes_count', 'order_direction' => 'desc']);
        $tags = (new TagActions\GetTags)->execute($request, paginate: false);

        return Inertia::render('tags/index', [
            'tags' => $tags,
            'filters' => [
                'search' => $request->input('search', ''),
                'order_by' => $request->input('order_by'),
                'order_direction' => $request->input('order_direction'),
            ],
        ]);
    }

    /** Tags are created in a modal on the manager. */
    public function create(): RedirectResponse
    {
        return redirect()->route('tags.index', ['new' => 1]);
    }

    public function store(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $validated = $request->validate([
            'tag' => ['required', 'string', 'max:50', 'unique:tags,tag'],
            'name' => ['required', 'string', 'max:255'],
            'color' => ['required', 'string', 'max:7', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        (new TagActions\CreateTag)->execute($validated);

        return redirect()->route('tags.index')->with('success', 'Tag created successfully.');
    }

    /** A tag's notes live in the notebook, filtered by that tag. */
    public function show(Tag $tag): RedirectResponse
    {
        return redirect()->route('notes.index', ['tag' => $tag->id]);
    }

    /** Tags are edited in a modal on the manager. */
    public function edit(Tag $tag): RedirectResponse
    {
        return redirect()->route('tags.index', ['edit' => $tag->tag]);
    }

    public function update(Request $request, Tag $tag): \Symfony\Component\HttpFoundation\Response
    {
        $validated = $request->validate([
            'tag' => ['string', 'max:50', 'unique:tags,tag,'.$tag->id],
            'name' => ['string', 'max:255'],
            'color' => ['string', 'max:7', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        (new TagActions\UpdateTag)->execute($tag, $validated);

        return redirect()->route('tags.index')->with('success', 'Tag updated successfully.');
    }

    public function destroy(Tag $tag): \Symfony\Component\HttpFoundation\Response
    {
        (new TagActions\DeleteTag)->execute($tag);

        return redirect()->route('tags.index')->with('success', 'Tag deleted successfully.');
    }
}
