<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Drawing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DrawingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $drawings = $request->user()
            ->drawings()
            ->select(['id', 'title', 'thumbnail', 'is_public', 'updated_at', 'created_at'])
            ->orderBy('updated_at', 'desc')
            ->get();

        return response()->json($drawings);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'data' => ['nullable', 'array'],
            'thumbnail' => ['nullable', 'string'],
        ]);

        $drawing = $request->user()->drawings()->create([
            'title' => $validated['title'] ?? 'Untitled Drawing',
            'data' => $validated['data'] ?? null,
            'thumbnail' => $validated['thumbnail'] ?? null,
        ]);

        return response()->json($drawing, 201);
    }

    public function show(Request $request, Drawing $drawing): JsonResponse
    {
        if ($drawing->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return response()->json($drawing);
    }

    public function update(Request $request, Drawing $drawing): JsonResponse
    {
        if ($drawing->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'data' => ['nullable', 'array'],
            'thumbnail' => ['nullable', 'string'],
            'is_public' => ['nullable', 'boolean'],
        ]);

        $drawing->update($validated);

        return response()->json($drawing);
    }

    public function togglePublic(Request $request, Drawing $drawing): JsonResponse
    {
        if ($drawing->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $drawing->update(['is_public' => ! $drawing->is_public]);

        return response()->json($drawing);
    }

    public function destroy(Request $request, Drawing $drawing): JsonResponse
    {
        if ($drawing->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $drawing->delete();

        return response()->json(['message' => 'Deleted']);
    }
}
