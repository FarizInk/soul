<?php

namespace App\Actions\TempUpload;

use App\Models\File;
use App\Models\Metadata;
use Aws\Command;
use Aws\S3\S3Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class UploadFile
{
    /**
     * Upload temp files (max 100MB each, auto-delete after 24h)
     *
     * @param  Request  $request  The HTTP request containing files
     * @return Metadata The metadata record with file info
     */
    public function execute(Request $request): Metadata
    {
        $files = $request->file('files');

        if (! $files || empty($files)) {
            throw new \InvalidArgumentException('No files provided');
        }

        // Create metadata record for temp-file
        $metadata = Metadata::create([
            'name' => 'temp-file',
            'data' => [
                'expires_at' => now()->addHours(24),
                'file_count' => is_array($files) ? count($files) : $files->count(),
            ],
        ]);

        // Upload each file to S3
        $uploadedFiles = [];
        $filesArray = is_array($files) ? $files : [$files];

        foreach ($filesArray as $file) {
            try {
                $uploadedFile = $this->uploadSingleFile($file, $metadata->id);
                $uploadedFiles[] = [
                    'id' => $uploadedFile->id,
                    'original_name' => $uploadedFile->original_name,
                    'filename' => $uploadedFile->filename,
                    'mime_type' => $uploadedFile->mime_type,
                    'size' => $uploadedFile->size,
                ];
            } catch (\Exception $e) {
                Log::error('Failed to upload temp file', [
                    'error' => $e->getMessage(),
                    'metadata_id' => $metadata->id,
                ]);
            }
        }

        // Update metadata with uploaded files info
        $metadata->update([
            'data' => array_merge($metadata->data, [
                'files' => $uploadedFiles,
                'uploaded_at' => now()->toIso8601String(),
            ]),
        ]);

        return $metadata->fresh();
    }

    /**
     * Upload a single file to S3
     */
    protected function uploadSingleFile($file, string $metadataId): File
    {
        $originalName = $file->getClientOriginalName();
        $extension = $file->getClientOriginalExtension();
        $filename = Str::slug(pathinfo($originalName, PATHINFO_FILENAME)).'-'.time().'-'.Str::random(6).'.'.$extension;

        // Generate S3 key with date-based path organization
        $s3Key = 'temp/'.date('Y/m/d').'/'.$filename;

        // Upload to S3
        $path = $file->storeAs(
            'temp/'.date('Y/m/d'),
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
        return File::create([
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
            'related_type' => 'metadata',
            'related_id' => $metadataId,
            'upload_source' => 'temp-upload',
        ]);
    }
}
