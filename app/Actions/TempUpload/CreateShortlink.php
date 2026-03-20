<?php

namespace App\Actions\TempUpload;

use App\Models\Metadata;
use Illuminate\Support\Str;

class CreateShortlink
{
    /**
     * Create a shortlink for sharing temp files
     *
     * @param  array  $fileIds  Array of file IDs to include in the shortlink
     * @return Metadata The metadata record with shortlink info
     */
    public function execute(array $fileIds): Metadata
    {
        if (empty($fileIds)) {
            throw new \InvalidArgumentException('No file IDs provided');
        }

        // Generate unique shortlink code (8 characters, random string)
        $shortlinkCode = $this->generateUniqueShortlink();

        // Create metadata record for shortlink
        $metadata = Metadata::create([
            'name' => 'temp-shortlink',
            'data' => [
                'shortlink_code' => $shortlinkCode,
                'file_ids' => $fileIds,
                'expires_at' => now()->addHours(24),
                'created_at' => now(),
            ],
        ]);

        return $metadata;
    }

    /**
     * Generate a unique shortlink code
     */
    protected function generateUniqueShortlink(): string
    {
        do {
            // Generate 8 character random string (lowercase alphanumeric)
            $code = Str::lower(Str::random(8));
        } while ($this->shortlinkExists($code));

        return $code;
    }

    /**
     * Check if shortlink already exists
     */
    protected function shortlinkExists(string $code): bool
    {
        return Metadata::where('name', 'temp-shortlink')
            ->where('data->shortlink_code', $code)
            ->exists();
    }
}
