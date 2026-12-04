<?php

namespace App\Actions\Note;

use App\Jobs\SummarizeLinkJob;
use App\Models\File;
use App\Models\Note;
use App\Models\TaggableRelation;
use Aws\Command;
use Aws\S3\S3Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UpdateNote
{
    /**
     * Update an existing note
     *
     * @return array{note: Note, deleted_files_count: int}
     */
    public function execute(Note $note, Request $request, array $validated): array
    {
        $linkChanged = false;
        $newLink = $validated['link'] ?? $note->link;

        // Check if link has changed
        if (isset($validated['link']) && $validated['link'] !== $note->link) {
            $linkChanged = true;
        }

        $note->update([
            'name' => $validated['name'] ?? $note->name,
            'link' => $newLink,
            'description' => $validated['description'] ?? $note->description,
            'is_public' => $validated['is_public'] ?? $note->is_public,
            'is_favorite' => $validated['is_favorite'] ?? $note->is_favorite,
            'is_pinned' => $validated['is_pinned'] ?? $note->is_pinned,
            // A new link gets a fresh set of auto-summarize attempts
            'link_summarize_failures' => $linkChanged ? 0 : $note->link_summarize_failures,
        ]);

        // Handle link_summarize if link changed
        if ($linkChanged && ! empty($newLink)) {
            // Check for existing summary from other notes (instant lookup)
            $existing = Note::where('link', $newLink)
                ->where('id', '!=', $note->id)
                ->whereNotNull('link_summarize')
                ->first();

            if ($existing) {
                $note->link_summarize = $existing->link_summarize;
                $note->save();
            } else {
                $note->link_summarize = null;
                $note->save();

                // Auto-summarize only public notes — private notes require a manual trigger.
                if ($note->is_public) {
                    SummarizeLinkJob::dispatch($note->id, $newLink);
                }
            }
        }

        // Handle tags with manual sync
        if (isset($validated['tag_ids'])) {
            $this->syncTags($note->id, $validated['tag_ids']);
        }

        // Handle file deletions
        $deletedFilesCount = 0;
        if (isset($validated['delete_file_ids'])) {
            $deletedFilesCount = $this->deleteFiles($note->id, $validated['delete_file_ids']);
        }

        // Handle new file uploads
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                try {
                    $this->uploadFile($file, $note->id, $validated['metadata'] ?? null);
                } catch (\Exception $e) {
                    Log::error('Failed to upload file', [
                        'error' => $e->getMessage(),
                        'note_id' => $note->id,
                    ]);
                }
            }
        }

        $note->load(['tags', 'files']);

        return [
            'note' => $note,
            'deleted_files_count' => $deletedFilesCount,
        ];
    }

    /**
     * Sync tags to note
     */
    protected function syncTags(string $noteId, array $tagIds): void
    {
        // Remove existing tags
        TaggableRelation::where('related_type', 'note')
            ->where('related_id', $noteId)
            ->delete();

        // Add new tags
        foreach ($tagIds as $tagId) {
            TaggableRelation::create([
                'tag_id' => $tagId,
                'related_type' => 'note',
                'related_id' => $noteId,
                'created_at' => now(),
            ]);
        }
    }

    /**
     * Delete files from S3 and database
     */
    protected function deleteFiles(string $noteId, array $fileIds): int
    {
        $deletedFilesCount = 0;

        foreach ($fileIds as $fileId) {
            $file = File::where('related_type', 'note')
                ->where('related_id', $noteId)
                ->find($fileId);

            if ($file) {
                try {
                    Storage::disk('s3')->delete($file->s3_key);
                    $file->delete();
                    $deletedFilesCount++;
                } catch (\Exception $e) {
                    Log::error('Failed to delete file', [
                        'file_id' => $fileId,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        return $deletedFilesCount;
    }

    /**
     * Upload a file to S3 and create database record
     */
    protected function uploadFile($file, string $noteId, $metadata = null): void
    {
        $originalName = $file->getClientOriginalName();
        $extension = $file->getClientOriginalExtension();
        $filename = Str::slug(pathinfo($originalName, PATHINFO_FILENAME)).'-'.time().'.'.$extension;

        // Generate S3 key with date-based path organization
        $s3Key = 'note/'.date('Y/m/d').'/'.$filename;

        // Upload to S3
        $path = $file->storeAs(
            'note/'.date('Y/m/d'),
            $filename,
            's3'
        );

        if (! $path) {
            throw new \Exception('Failed to upload file to S3');
        }

        // Get file size
        $size = $file->getSize();

        // Get S3 metadata
        $s3Bucket = config('filesystems.disks.s3.bucket');
        $s3Region = config('filesystems.disks.s3.region');
        $s3Location = $s3Bucket;
        $s3Etag = '';

        // Try to get S3 metadata using AWS SDK directly
        try {
            $s3Config = config('filesystems.disks.s3');
            $s3Client = new S3Client([
                'region' => $s3Config['region'] ?? 'us-east-1',
                'credentials' => [
                    'key' => $s3Config['key'] ?? '',
                    'secret' => $s3Config['secret'] ?? '',
                ],
                'version' => 'latest',
            ]);

            $headObject = $s3Client->execute(new Command('HeadObject', [
                'Bucket' => $s3Bucket,
                'Key' => $s3Key,
            ]));
            $s3Etag = $headObject->get('ETag');
            $s3Location = $s3Client->getEndpoint()->getHost();
        } catch (\Exception $e) {
            // Keep default values on error
        }

        // Create file record
        File::create([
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
            'related_type' => 'note',
            'related_id' => $noteId,
            'upload_source' => 'api',
            'metadata' => $metadata,
        ]);
    }
}
