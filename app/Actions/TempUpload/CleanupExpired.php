<?php

namespace App\Actions\TempUpload;

use App\Models\File;
use App\Models\Metadata;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class CleanupExpired
{
    /**
     * Clean up expired temp files and shortlinks (older than 24 hours)
     *
     * @return array Array with cleanup stats
     */
    public function execute(): array
    {
        $stats = [
            'deleted_files_count' => 0,
            'deleted_shortlinks_count' => 0,
            'deleted_s3_keys' => [],
            'errors' => [],
        ];

        // Clean up expired temp files
        $this->cleanupExpiredTempFiles($stats);

        // Clean up expired shortlinks
        $this->cleanupExpiredShortlinks($stats);

        return $stats;
    }

    /**
     * Clean up expired temp files (name = 'temp-file')
     */
    protected function cleanupExpiredTempFiles(array &$stats): void
    {
        $expiredMetadata = Metadata::where('name', 'temp-file')
            ->whereNotNull('data->expires_at')
            ->where('data->expires_at', '<', now())
            ->get();

        foreach ($expiredMetadata as $metadata) {
            try {
                // Get all files related to this metadata
                $files = File::where('related_type', 'metadata')
                    ->where('related_id', $metadata->id)
                    ->get();

                foreach ($files as $file) {
                    // Delete from S3
                    if ($file->s3_key) {
                        $this->deleteFromS3($file->s3_key, $stats);
                    }

                    // Delete file record
                    $file->delete();
                    $stats['deleted_files_count']++;
                }

                // Delete metadata record
                $metadata->delete();
            } catch (\Exception $e) {
                $stats['errors'][] = "Failed to cleanup temp file {$metadata->id}: {$e->getMessage()}";
                Log::error('Failed to cleanup expired temp file', [
                    'metadata_id' => $metadata->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Clean up expired shortlinks (name = 'temp-shortlink')
     */
    protected function cleanupExpiredShortlinks(array &$stats): void
    {
        $expiredShortlinks = Metadata::where('name', 'temp-shortlink')
            ->whereNotNull('data->expires_at')
            ->where('data->expires_at', '<', now())
            ->get();

        foreach ($expiredShortlinks as $shortlink) {
            try {
                // Delete metadata record (files are not deleted here, they're tied to temp-file metadata)
                $shortlink->delete();
                $stats['deleted_shortlinks_count']++;
            } catch (\Exception $e) {
                $stats['errors'][] = "Failed to cleanup shortlink {$shortlink->id}: {$e->getMessage()}";
                Log::error('Failed to cleanup expired shortlink', [
                    'metadata_id' => $shortlink->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Delete file from S3
     */
    protected function deleteFromS3(string $s3Key, array &$stats): void
    {
        try {
            Storage::disk('s3')->delete($s3Key);
            $stats['deleted_s3_keys'][] = $s3Key;
        } catch (\Exception $e) {
            $stats['errors'][] = "Failed to delete from S3: {$s3Key} - {$e->getMessage()}";
            Log::error('Failed to delete file from S3', [
                's3_key' => $s3Key,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
