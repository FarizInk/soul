<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\File;
use App\Models\Note;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Aws\S3\S3Client;
use Aws\S3\Exception\S3Exception;
use Aws\Command;

class FileController extends Controller
{
    /**
     * Upload files and attach to a note
     *
     * POST /api/files/upload
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function upload(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'files' => ['required', 'array', 'max:10'],
            'files.*' => ['file', 'max:10240'], // Max 10MB per file
            'related_type' => ['nullable', 'in:note,event,metadata'],
            'related_id' => ['nullable', 'uuid'],
            'metadata' => ['nullable', 'array'],
        ]);

        $uploadedFiles = [];
        $relatedType = $validated['related_type'] ?? 'note';
        $relatedId = $validated['related_id'] ?? null;

        foreach ($validated['files'] as $file) {
            try {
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

                // Get S3 metadata
                $s3 = Storage::disk('s3');
                $s3Client = $s3->getAdapter()->getClient();

                $s3Metadata = [
                    'Bucket' => config('filesystems.disks.s3.bucket'),
                    'Key' => $s3Key,
                ];

                try {
                    $headObject = $s3Client->execute(new \Aws\Command('HeadObject', $s3Metadata));
                    $s3Etag = $headObject->get('ETag');
                    $s3Location = $s3Client->getEndpoint()->getHost();
                    $s3Bucket = config('filesystems.disks.s3.bucket');
                    $s3Region = config('filesystems.disks.s3.region');
                } catch (S3Exception $e) {
                    // Continue with null values if head object fails
                    $s3Etag = null;
                    $s3Location = null;
                    $s3Bucket = null;
                    $s3Region = null;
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
                    'metadata' => $validated['metadata'] ?? null,
                ]);

                // Generate presigned URL
                $presignedUrl = $this->generatePresignedUrl($s3Key);

                $uploadedFiles[] = [
                    'id' => $fileRecord->id,
                    'original_name' => $fileRecord->original_name,
                    'filename' => $fileRecord->filename,
                    'mime_type' => $fileRecord->mime_type,
                    'size' => $fileRecord->size,
                    'presigned_url' => $presignedUrl,
                    'upload_source' => $fileRecord->upload_source,
                    'metadata' => $fileRecord->metadata,
                    'created_at' => $fileRecord->created_at,
                    'updated_at' => $fileRecord->updated_at,
                ];

            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'UPLOAD_ERROR',
                        'message' => 'Failed to upload file: ' . $e->getMessage(),
                    ],
                ], 500);
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'files' => $uploadedFiles,
                'count' => count($uploadedFiles),
            ],
        ], 201);
    }

    /**
     * Generate presigned URL for S3 file access
     *
     * @param string $s3Key
     * @param int $expiresIn Expiration time in seconds (default: 3600 = 1 hour)
     * @return string|null
     */
    protected function generatePresignedUrl(string $s3Key, int $expiresIn = 3600): ?string
    {
        try {
            $s3 = Storage::disk('s3');
            $s3Client = $s3->getAdapter()->getClient();

            $command = $s3Client->getCommand('GetObjectCommand', [
                'Bucket' => config('filesystems.disks.s3.bucket'),
                'Key' => $s3Key,
            ]);

            $request = $s3Client->createPresignedRequest($command, "+{$expiresIn} seconds");

            return (string) $request->getUri();
        } catch (\Exception $e) {
            \Log::error('Failed to generate presigned URL', [
                's3_key' => $s3Key,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Delete a file
     *
     * DELETE /api/files/{id}
     *
     * @param File $file
     * @return JsonResponse
     */
    public function destroy(File $file): JsonResponse
    {
        try {
            // Delete from S3
            Storage::disk('s3')->delete($file->s3_key);

            // Soft delete from database
            $file->delete();

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $file->id,
                    'deleted' => true,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'DELETE_ERROR',
                    'message' => 'Failed to delete file: ' . $e->getMessage(),
                ],
            ], 500);
        }
    }

    /**
     * Get file info with presigned URL
     *
     * GET /api/files/{id}
     *
     * @param File $file
     * @return JsonResponse
     */
    public function show(File $file): JsonResponse
    {
        $presignedUrl = $this->generatePresignedUrl($file->s3_key);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $file->id,
                'original_name' => $file->original_name,
                'filename' => $file->filename,
                'mime_type' => $file->mime_type,
                'size' => $file->size,
                'presigned_url' => $presignedUrl,
                'upload_source' => $file->upload_source,
                'metadata' => $file->metadata,
                'created_at' => $file->created_at,
                'updated_at' => $file->updated_at,
            ],
        ]);
    }

    /**
     * Get files for a specific note
     *
     * GET /api/notes/{note}/files
     *
     * @param Note $note
     * @return JsonResponse
     */
    public function indexForNote(Note $note): JsonResponse
    {
        $files = File::where('related_type', 'note')
            ->where('related_id', $note->id)
            ->whereNull('deleted_at')
            ->orderByDesc('created_at')
            ->get();

        $filesWithPresignedUrls = $files->map(function ($file) {
            $presignedUrl = $this->generatePresignedUrl($file->s3_key);

            return [
                'id' => $file->id,
                'original_name' => $file->original_name,
                'filename' => $file->filename,
                'mime_type' => $file->mime_type,
                'size' => $file->size,
                'presigned_url' => $presignedUrl,
                'upload_source' => $file->upload_source,
                'metadata' => $file->metadata,
                'created_at' => $file->created_at,
                'updated_at' => $file->updated_at,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'files' => $filesWithPresignedUrls,
                'count' => $filesWithPresignedUrls->count(),
            ],
        ]);
    }
}
