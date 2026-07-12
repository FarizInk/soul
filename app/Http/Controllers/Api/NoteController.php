<?php

namespace App\Http\Controllers\Api;

use App\Actions\Note as NoteActions;
use App\Http\Controllers\Controller;
use App\Models\Note;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class NoteController extends Controller
{
    public function checkLink(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'url'],
        ]);

        $result = (new NoteActions\CheckLink)->execute($validated['url']);

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $notes = (new NoteActions\GetNotes)->execute($request, $request->user());

        // Add presigned URLs to files
        $notes->getCollection()->transform(function ($note) {
            NoteActions\FileHelper::attachPresignedUrls($note->files);

            return $note;
        });

        return response()->json([
            'success' => true,
            'data' => [
                'notes' => $notes->items(),
                'pagination' => [
                    'page' => $notes->currentPage(),
                    'limit' => $notes->perPage(),
                    'total' => $notes->total(),
                    'totalPages' => $notes->lastPage(),
                ],
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'link' => ['nullable', 'url', 'max:2048'],
            'description' => ['nullable', 'string'],
            'is_public' => ['nullable', 'boolean'],
            'is_favorite' => ['nullable', 'boolean'],
            'is_pinned' => ['nullable', 'boolean'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['string'],
            'files' => ['nullable', 'array', 'max:10'],
            'files.*' => ['file', 'max:10240'], // Max 10MB per file
            'metadata' => ['nullable', 'array'],
        ]);

        $note = (new NoteActions\CreateNote)->execute($request, $validated);

        // Add presigned URLs to files
        NoteActions\FileHelper::attachPresignedUrls($note->files);

        return response()->json([
            'success' => true,
            'data' => $note->toArray(),
        ], 201);
    }

    public function show(Request $request, Note $note): JsonResponse
    {
        try {
            $note = (new NoteActions\GetNote)->execute($note, $request->user());

            // Add presigned URLs to files
            NoteActions\FileHelper::attachPresignedUrls($note->files);

            return response()->json([
                'success' => true,
                'data' => array_merge($note->toArray(), [
                    'summarize_status' => (new NoteActions\GetNoteSummarizeStatus)->execute($note),
                ]),
            ]);
        } catch (AccessDeniedHttpException $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => 'This note is not public. Admin access required.',
                ],
            ], 403);
        }
    }

    public function update(Request $request, Note $note): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'link' => ['nullable', 'url', 'max:2048'],
            'description' => ['nullable', 'string'],
            'is_public' => ['nullable', 'boolean'],
            'is_favorite' => ['nullable', 'boolean'],
            'is_pinned' => ['nullable', 'boolean'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['string'],
            'files' => ['nullable', 'array', 'max:10'],
            'files.*' => ['file', 'max:10240'],
            'delete_file_ids' => ['nullable', 'array'],
            'delete_file_ids.*' => ['string'],
            'metadata' => ['nullable', 'array'],
        ]);

        $result = (new NoteActions\UpdateNote)->execute($note, $request, $validated);

        // Add presigned URLs to files
        NoteActions\FileHelper::attachPresignedUrls($result['note']->files);

        return response()->json([
            'success' => true,
            'data' => $result['note']->toArray(),
        ]);
    }

    public function togglePin(Note $note): JsonResponse
    {
        $note->update(['is_pinned' => ! $note->is_pinned]);

        return response()->json([
            'success' => true,
            'data' => $note->fresh()->toArray(),
        ]);
    }

    public function destroy(Note $note): JsonResponse
    {
        $result = (new NoteActions\DeleteNote)->execute($note);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $note->id,
                'deleted' => true,
                'message' => "Note deleted successfully with {$result['deleted_files_count']} files.",
                'deleted_files_count' => $result['deleted_files_count'],
            ],
        ]);
    }

    public function deleted(Request $request): JsonResponse
    {
        $notes = (new NoteActions\GetDeletedNotes)->execute($request);

        return response()->json([
            'success' => true,
            'data' => [
                'notes' => $notes->items(),
                'pagination' => [
                    'page' => $notes->currentPage(),
                    'limit' => $notes->perPage(),
                    'total' => $notes->total(),
                    'totalPages' => $notes->lastPage(),
                ],
            ],
        ]);
    }

    public function restore(string $noteId): JsonResponse
    {
        $note = (new NoteActions\RestoreNote)->execute($noteId);

        // Add presigned URLs to files
        NoteActions\FileHelper::attachPresignedUrls($note->files);

        return response()->json([
            'success' => true,
            'data' => $note->toArray(),
        ]);
    }

    public function permanentDestroy(string $noteId): JsonResponse
    {
        $result = (new NoteActions\PermanentlyDeleteNote)->execute($noteId);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $noteId,
                'deleted' => true,
                'permanent' => true,
                'message' => 'Note permanently deleted',
                'deleted_files_count' => $result['deleted_files_count'],
            ],
        ]);
    }

    public function regenerateSummarize(Request $request, Note $note): JsonResponse
    {
        if (! $note->link) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'NO_LINK',
                    'message' => 'This note has no link to summarize.',
                ],
            ], 400);
        }

        $note = (new NoteActions\RegenerateNoteSummarize)->execute($note);

        return response()->json([
            'success' => true,
            'data' => $note->toArray(),
        ]);
    }
}
