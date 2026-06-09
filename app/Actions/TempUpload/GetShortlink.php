<?php

namespace App\Actions\TempUpload;

use App\Models\File;
use App\Models\Metadata;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class GetShortlink
{
    /**
     * Get files by shortlink code
     *
     * @param  string  $shortlinkCode  The shortlink code
     * @return array Array of files with presigned URLs
     *
     * @throws ModelNotFoundException
     */
    public function execute(string $shortlinkCode): array
    {
        // Find metadata by shortlink code
        $metadata = Metadata::where('name', 'temp-shortlink')
            ->where('data->shortlink_code', $shortlinkCode)
            ->firstOrFail();

        $fileIds = $metadata->data['file_ids'] ?? [];

        if (empty($fileIds)) {
            return [];
        }

        // Get files by IDs
        $files = File::whereIn('id', $fileIds)->get();

        // Attach presigned URLs
        $files->each(function ($file) {
            $file->presigned_url = $this->generatePresignedUrl($file->s3_key);
        });

        return [
            'shortlink_code' => $shortlinkCode,
            'expires_at' => $metadata->data['expires_at'] ?? null,
            'files' => $files->toArray(),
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
                Carbon::now()->addSeconds($expiresIn)
            );
        } catch (\Exception $e) {
            Log::error('Failed to generate presigned URL', [
                's3_key' => $s3Key,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }
}
