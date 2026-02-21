<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Str;

class TagController extends Controller
{
    public function index(Request $request): \Inertia\Response
    {
        $tags = Tag::query()
            ->when($request->has('search'), fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('name', 'asc')
            ->get();

        return Inertia::render('tags/index', [
            'tags' => $tags,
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

        Tag::query()->create([
            'id' => Str::uuid()->toString(),
            'tag' => $validated['tag'],
            'name' => $validated['name'],
            'color' => $validated['color'],
        ]);

        return redirect()->route('tags.index')->with('success', 'Tag created successfully.');
    }

    public function show(Tag $tag): \Inertia\Response
    {
        $tag->load(['notes']);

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

        $tag->update([
            'tag' => $validated['tag'] ?? $tag->tag,
            'name' => $validated['name'] ?? $tag->name,
            'color' => $validated['color'] ?? $tag->color,
        ]);

        return redirect()->route('tags.index')->with('success', 'Tag updated successfully.');
    }

    public function destroy(Tag $tag): \Symfony\Component\HttpFoundation\Response
    {
        $tag->notes()->detach();
        $tag->events()->detach();
        $tag->delete();

        return redirect()->route('tags.index')->with('success', 'Tag deleted successfully.');
    }
}
