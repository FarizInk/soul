<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TagController extends Controller
{
    public function index(): JsonResponse
    {
        $tags = Tag::query()->orderBy('created_at', 'desc')->paginate(10);

        return response()->json($tags);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tag' => ['required', 'string', 'max:50', 'unique:tags,tag'],
            'name' => ['nullable', 'string', 'max:255'],
            'color' => ['nullable', 'hex_color', 'max:7'],
        ]);

        $tag = new Tag();
        $tag->id = Str::uuid()->toString();
        $tag->tag = $validated['tag'];
        $tag->name = $validated['name'] ?? null;
        $tag->color = $validated['color'] ?? null;
        $tag->save();

        return response()->json($tag, 201);
    }

    public function show(Tag $tag): JsonResponse
    {
        return response()->json($tag);
    }

    public function update(Request $request, Tag $tag): JsonResponse
    {
        $validated = $request->validate([
            'tag' => ['nullable', 'string', 'max:50', 'unique:tags,tag,' . $tag->id],
            'name' => ['nullable', 'string', 'max:255'],
            'color' => ['nullable', 'hex_color', 'max:7'],
        ]);

        $tag->update(array_filter($validated, fn ($value) => $value !== null));

        return response()->json($tag);
    }

    public function destroy(Tag $tag): JsonResponse
    {
        $tag->delete();

        return response()->json(null, 204);
    }
}
