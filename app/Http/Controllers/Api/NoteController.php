<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Note;
use App\Models\File;
use App\Models\TaggableRelation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class NoteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user && $user->is_admin;

        $query = Note::query()->with(['tags', 'files']);

        // Access Control: Non-admin users can only see public notes
        if (!$isAdmin) {
            $query->where('is_public', true);
        }

        // Search in name, link, or description
        if ($request->has('search')) {
            $searchTerm = '%' . strtolower($request->input('search')) . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', $searchTerm)
                    ->orWhere('link', 'like', $searchTerm)
                    ->orWhere('description', 'like', $searchTerm);
            });
        }

        // Filter by is_favorite (public filter)
        if ($request->has('is_favorite')) {
            $query->where('is_favorite', $request->boolean('is_favorite'));
        }

        // Filter by tag_id (legacy, for backward compatibility)
        if ($request->has('tag')) {
            $query->whereHas('tags', fn($q) => $q->where('tags.id', $request->input('tag')));
        }

        // Admin-only filters: include_tags
        if ($isAdmin && $request->has('include_tags')) {
            $includeTags = explode(',', $request->input('include_tags'));
            $query->whereHas('tags', function ($q) use ($includeTags) {
                $q->whereIn('tags.id', $includeTags);
            });
        }

        // Admin-only filters: exclude_tags
        if ($isAdmin && $request->has('exclude_tags')) {
            $excludeTags = explode(',', $request->input('exclude_tags'));
            $query->whereDoesntHave('tags', function ($q) use ($excludeTags) {
                $q->whereIn('tags.id', $excludeTags);
            });
        }

        // Sorting
        $sortBy = $request->input('sort_by', 'updated_at');
        $sortOrder = $request->input('sort_order', 'desc');
        if (in_array($sortBy, ['created_at', 'updated_at', 'name'])) {
            $query->orderBy($sortBy, $sortOrder);
        } else {
            $query->orderBy('updated_at', 'desc');
        }

        $notes = $query->paginate($request->input('limit', 10));

        // Add presigned URLs to files
        $notes->getCollection()->transform(function ($note) {
            $note->files->each(function ($file) {
                $file->presigned_url = $this->generatePresignedUrl($file->s3_key);
                unset($file->s3_key, $file->s3_location, $file->s3_bucket, $file->s3_region, $file->s3_etag);
            });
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
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['string'],
            'files' => ['nullable', 'array', 'max:10'],
            'files.*' => ['file', 'max:10240'], // Max 10MB per file
            'metadata' => ['nullable', 'array'],
        ]);

        $note = new Note();
        $note->id = Str::uuid()->toString();
        $note->name = $validated['name'];
        $note->link = $validated['link'] ?? null;
        $note->description = $validated['description'] ?? null;
        $note->is_public = $validated['is_public'] ?? false;
        $note->is_favorite = $validated['is_favorite'] ?? false;
        $note->save();

        // Handle tags with manual sync to include related_type
        if (isset($validated['tag_ids'])) {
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

        // Handle file uploads
        $uploadedFiles = [];
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                try {
                    $uploadedFile = $this->uploadFile($file, 'note', $note->id, $validated['metadata'] ?? null);
                    $uploadedFiles[] = $uploadedFile;
                } catch (\Exception $e) {
                    // Log error but continue with other files
                    \Log::error('Failed to upload file', [
                        'error' => $e->getMessage(),
                        'note_id' => $note->id,
                    ]);
                }
            }
        }

        $note->load(['tags', 'files']);

        // Add presigned URLs to files
        $note->files->each(function ($file) {
            $file->presigned_url = $this->generatePresignedUrl($file->s3_key);
            unset($file->s3_key, $file->s3_location, $file->s3_bucket, $file->s3_region, $file->s3_etag);
        });

        return response()->json([
            'success' => true,
            'data' => $note->toArray(),
        ], 201);
    }

    public function show(Request $request, Note $note): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user && $user->is_admin;

        // Access Control: Non-admin users can only access public notes
        if (!$isAdmin && !$note->is_public) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => 'This note is not public. Admin access required.',
                ],
            ], 403);
        }

        $note->load(['tags', 'files']);

        // Add presigned URLs to files
        $note->files->each(function ($file) {
            $file->presigned_url = $this->generatePresignedUrl($file->s3_key);
            unset($file->s3_key, $file->s3_location, $file->s3_bucket, $file->s3_region, $file->s3_etag);
        });

        return response()->json([
            'success' => true,
            'data' => $note->toArray(),
        ]);
    }

    public function update(Request $request, Note $note): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'link' => ['nullable', 'url', 'max:2048'],
            'description' => ['nullable', 'string'],
            'is_public' => ['nullable', 'boolean'],
            'is_favorite' => ['nullable', 'boolean'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['string'],
            'files' => ['nullable', 'array', 'max:10'],
            'files.*' => ['file', 'max:10240'],
            'delete_file_ids' => ['nullable', 'array'],
            'delete_file_ids.*' => ['string'],
            'metadata' => ['nullable', 'array'],
        ]);

        $note->update([
            'name' => $validated['name'] ?? $note->name,
            'link' => $validated['link'] ?? $note->link,
            'description' => $validated['description'] ?? $note->description,
            'is_public' => $validated['is_public'] ?? $note->is_public,
            'is_favorite' => $validated['is_favorite'] ?? $note->is_favorite,
        ]);

        // Handle tags with manual sync
        if (isset($validated['tag_ids'])) {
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

        // Handle file deletions
        $deletedFilesCount = 0;
        if (isset($validated['delete_file_ids'])) {
            foreach ($validated['delete_file_ids'] as $fileId) {
                $file = File::where('related_type', 'note')
                    ->where('related_id', $note->id)
                    ->find($fileId);

                if ($file) {
                    try {
                        // Delete from S3
                        Storage::disk('s3')->delete($file->s3_key);
                        // Soft delete from database
                        $file->delete();
                        $deletedFilesCount++;
                    } catch (\Exception $e) {
                        \Log::error('Failed to delete file', [
                            'file_id' => $fileId,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            }
        }

        // Handle new file uploads
        $uploadedFiles = [];
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                try {
                    $uploadedFile = $this->uploadFile($file, 'note', $note->id, $validated['metadata'] ?? null);
                    $uploadedFiles[] = $uploadedFile;
                } catch (\Exception $e) {
                    \Log::error('Failed to upload file', [
                        'error' => $e->getMessage(),
                        'note_id' => $note->id,
                    ]);
                }
            }
        }

        $note->load(['tags', 'files']);

        // Add presigned URLs to files
        $note->files->each(function ($file) {
            $file->presigned_url = $this->generatePresignedUrl($file->s3_key);
            unset($file->s3_key, $file->s3_location, $file->s3_bucket, $file->s3_region, $file->s3_etag);
        });

        return response()->json([
            'success' => true,
            'data' => $note->toArray(),
        ]);
    }

    public function destroy(Note $note): JsonResponse
    {
        // Delete all associated files from S3
        $files = File::where('related_type', 'note')
            ->where('related_id', $note->id)
            ->get();

        $deletedFilesCount = 0;
        foreach ($files as $file) {
            try {
                Storage::disk('s3')->delete($file->s3_key);
                $file->delete();
                $deletedFilesCount++;
            } catch (\Exception $e) {
                \Log::error('Failed to delete file', [
                    'file_id' => $file->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Delete tag relations
        TaggableRelation::where('related_type', 'note')
            ->where('related_id', $note->id)
            ->delete();

        $note->delete();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $note->id,
                'deleted' => true,
                'message' => "Note deleted successfully with {$deletedFilesCount} files.",
                'deleted_files_count' => $deletedFilesCount,
            ],
        ]);
    }

    /**
     * Upload a file to S3 and create database record
     */
    protected function uploadFile($file, string $relatedType, string $relatedId, $metadata = null): array
    {
        // Generate clean filename
        $originalName = $file->getClientOriginalName();
        $extension = $file->getClientOriginalExtension();
        $filename = Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) . '-' . time() . '.' . $extension;

        // Generate S3 key with date-based path organization
        $s3Key = $relatedType . '/' . date('Y/m/d') . '/' . $filename;

        // Upload to S3
        $path = $file->storeAs(
            $relatedType . '/' . date('Y/m/d'),
            $filename,
            's3'
        );

        if (!$path) {
            throw new \Exception('Failed to upload file to S3');
        }

        // Get file size
        $size = $file->getSize();

        // Get S3 metadata - use config values directly instead of trying to get client from adapter
        $s3Bucket = config('filesystems.disks.s3.bucket');
        $s3Region = config('filesystems.disks.s3.region');
        $s3Location = $s3Bucket; // Default to bucket name
        $s3Etag = ''; // Default to empty string

        // Try to get S3 metadata using AWS SDK directly
        try {
            $s3Config = config('filesystems.disks.s3');
            $s3Client = new \Aws\S3\S3Client([
                'region' => $s3Config['region'] ?? 'us-east-1',
                'credentials' => [
                    'key' => $s3Config['key'] ?? '',
                    'secret' => $s3Config['secret'] ?? '',
                ],
                'version' => 'latest',
            ]);

            $headObject = $s3Client->execute(new \Aws\Command('HeadObject', [
                'Bucket' => $s3Bucket,
                'Key' => $s3Key,
            ]));
            $s3Etag = $headObject->get('ETag');
            $s3Location = $s3Client->getEndpoint()->getHost();
        } catch (\Exception $e) {
            // Keep default values on error
        }

        // Create file record
        $fileRecord = File::create([
            'id' => Str::uuid()->toString(),
            'original_name' => $originalName,
            'filename' => $filename,
            'mime_type' => $file->getMimeType(),
            'size' => $size,
            's3_key' => $s3Key,
            's3_location' => $s3Location,
            's3_bucket' => $s3Bucket,
            's3_region' => $s3Region,
            's3_etag' => $s3Etag,
            'related_type' => $relatedType,
            'related_id' => $relatedId,
            'upload_source' => 'api',
            'metadata' => $metadata,
        ]);

        return [
            'id' => $fileRecord->id,
            'original_name' => $fileRecord->original_name,
            'filename' => $fileRecord->filename,
            'mime_type' => $fileRecord->mime_type,
            'size' => $fileRecord->size,
            'presigned_url' => $this->generatePresignedUrl($s3Key),
            'upload_source' => $fileRecord->upload_source,
            'metadata' => $fileRecord->metadata,
            'created_at' => $fileRecord->created_at,
            'updated_at' => $fileRecord->updated_at,
        ];
    }

    /**
     * Generate presigned URL for S3 file access
     */
    protected function generatePresignedUrl(string $s3Key, int $expiresIn = 3600): ?string
    {
        try {
            return Storage::disk('s3')->temporaryUrl(
                $s3Key,
                now()->addSeconds($expiresIn)
            );
        } catch (\Exception $e) {
            \Log::error('Failed to generate presigned URL', [
                's3_key' => $s3Key,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Get deleted notes
     */
    public function deleted(Request $request): JsonResponse
    {
        $query = Note::onlyTrashed()->with(['tags']);

        // Search in deleted notes
        if ($request->has('search')) {
            $searchTerm = '%' . strtolower($request->input('search')) . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', $searchTerm)
                    ->orWhere('link', 'like', $searchTerm)
                    ->orWhere('description', 'like', $searchTerm);
            });
        }

        // Filter by single tag_id
        if ($request->has('tag')) {
            $query->whereHas('tags', fn($q) => $q->where('tags.id', $request->input('tag')));
        }

        $notes = $query->orderBy('deleted_at', 'desc')
            ->paginate($request->input('limit', 10));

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

    /**
     * Restore a deleted note
     */
    public function restore(string $noteId): JsonResponse
    {
        $note = Note::withTrashed()->findOrFail($noteId);
        $note->restore();

        $note->load(['tags', 'files']);

        // Add presigned URLs to files
        $note->files->each(function ($file) {
            $file->presigned_url = $this->generatePresignedUrl($file->s3_key);
            unset($file->s3_key, $file->s3_location, $file->s3_bucket, $file->s3_region, $file->s3_etag);
        });

        return response()->json([
            'success' => true,
            'data' => $note->toArray(),
        ]);
    }

    /**
     * Permanently delete a note
     */
    public function permanentDestroy(string $noteId): JsonResponse
    {
        $note = Note::withTrashed()->findOrFail($noteId);
        // Delete all associated files from S3
        $files = File::where('related_type', 'note')
            ->where('related_id', $note->id)
            ->get();

        $deletedFilesCount = 0;
        foreach ($files as $file) {
            try {
                Storage::disk('s3')->delete($file->s3_key);
                $file->delete();
                $deletedFilesCount++;
            } catch (\Exception $e) {
                \Log::error('Failed to delete file', [
                    'file_id' => $file->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Detach all tags
        TaggableRelation::where('related_type', 'note')
            ->where('related_id', $note->id)
            ->delete();

        // Permanently delete the note
        $note->forceDelete();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $note->id,
                'deleted' => true,
                'permanent' => true,
                'message' => 'Note permanently deleted',
                'deleted_files_count' => $deletedFilesCount,
            ],
        ]);
    }
}
