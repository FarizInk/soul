<?php

namespace App\Http\Controllers\Api;

use App\Actions\Tag as TagActions;
use App\Http\Controllers\Controller;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TagController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tags = (new TagActions\GetTags())->execute($request, paginate: true);

        return response()->json($tags);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tag' => ['required', 'string', 'max:50', 'unique:tags,tag'],
            'name' => ['nullable', 'string', 'max:255'],
            'color' => ['nullable', 'hex_color', 'max:7'],
        ]);

        $tag = (new TagActions\CreateTag())->execute($validated);

        return response()->json($tag, 201);
    }

    public function show(Tag $tag): JsonResponse
    {
        $tag = (new TagActions\GetTag())->execute($tag, withNotes: false);

        return response()->json($tag);
    }

    public function update(Request $request, Tag $tag): JsonResponse
    {
        $validated = $request->validate([
            'tag' => ['nullable', 'string', 'max:50', 'unique:tags,tag,' . $tag->id],
            'name' => ['nullable', 'string', 'max:255'],
            'color' => ['nullable', 'hex_color', 'max:7'],
        ]);

        $tag = (new TagActions\UpdateTag())->execute($tag, $validated);

        return response()->json($tag);
    }

    public function destroy(Tag $tag): JsonResponse
    {
        (new TagActions\DeleteTag())->execute($tag);

        return response()->json(null, 204);
    }
}
