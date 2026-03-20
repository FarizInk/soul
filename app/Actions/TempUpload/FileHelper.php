<?php

namespace App\Actions\TempUpload;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class FileHelper
{
    /**
     * Generate presigned URL for S3 file access
     */
    public static function generatePresignedUrl(string $s3Key, int $expiresIn = 3600): ?string
    {
        try {
            return Storage::disk('s3')->temporaryUrl(
                $s3Key,
                now()->addSeconds($expiresIn)
            );
        } catch (\Exception $e) {
            Log::error('Failed to generate presigned URL', [
                's3_key' => $s3Key,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Add presigned URLs to files collection and hide sensitive data
     */
    public static function attachPresignedUrls($files): void
    {
        $files->each(function ($file) {
            $file->presigned_url = self::generatePresignedUrl($file->s3_key);
            unset($file->s3_key, $file->s3_location, $file->s3_bucket, $file->s3_region, $file->s3_etag);
        });
    }
}
