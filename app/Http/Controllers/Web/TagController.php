<?php

namespace App\Http\Controllers\Web;

use App\Actions\Tag as TagActions;
use App\Http\Controllers\Controller;
use App\Models\Tag;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TagController extends Controller
{
    public function index(Request $request): \Inertia\Response
    {
        $tags = (new TagActions\GetTags)->execute($request, paginate: false);

        return Inertia::render('tags/index', [
            'tags' => $tags,
            'filters' => [
                'search' => $request->input('search', ''),
                'order_by' => $request->input('order_by', 'created_at'),
                'order_direction' => $request->input('order_direction', 'desc'),
            ],
        ]);
    }

    public function create(): \Inertia\Response
    {
        return Inertia::render('tags/create');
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

    public function show(Tag $tag): \Inertia\Response
    {
        $tag->load(['notes' => function ($query) {
            $query->select(['id', 'name', 'description', 'is_public', 'is_favorite', 'updated_at']);
        }]);

        return Inertia::render('tags/show', [
            'tag' => $tag,
        ]);
    }

    public function edit(Tag $tag): \Inertia\Response
    {
        return Inertia::render('tags/edit', [
            'tag' => $tag,
        ]);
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
