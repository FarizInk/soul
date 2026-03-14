<?php

namespace App\Actions\Note;

use App\Models\File;
use App\Models\Note;
use App\Models\TaggableRelation;
use App\Services\SummarizerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CreateNote
{
    /**
     * Create a new note with tags and files
     */
    public function execute(Request $request, array $validated): Note
    {
        $note = new Note;
        $note->id = Str::uuid()->toString();
        $note->name = $validated['name'];
        $note->link = $validated['link'] ?? null;
        $note->description = $validated['description'] ?? null;
        $note->is_public = $validated['is_public'] ?? false;
        $note->is_favorite = $validated['is_favorite'] ?? false;

        // Generate link_summarize if link is provided
        if (! empty($validated['link'])) {
            $note->link_summarize = $this->generateOrCopySummarize($validated['link']);
        }

        $note->save();

        // Handle tags with manual sync to include related_type
        if (isset($validated['tag_ids'])) {
            $this->syncTags($note->id, $validated['tag_ids']);
        }

        // Handle file uploads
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

        return $note->load(['tags', 'files']);
    }

    /**
     * Generate or copy link_summarize for the given URL
     */
    protected function generateOrCopySummarize(string $url): ?string
    {
        // First, check if there's an exact match (copy existing summary)
        $exactMatch = Note::where('link', $url)->first();

        if ($exactMatch && $exactMatch->link_summarize) {
            return $exactMatch->link_summarize;
        }

        // Generate new summary using SummarizerService
        try {
            $summarizer = new SummarizerService;
            $result = $summarizer->summarizeUrl($url);

            if ($result['success'] && ! empty($result['summary'])) {
                return $result['summary'];
            }
        } catch (\Exception $e) {
            Log::error('Failed to generate link summarize', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);
        }

        return null;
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
