<?php

namespace App\Actions\Note;

use App\Models\File;
use App\Models\Note;
use App\Models\TaggableRelation;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class PermanentlyDeleteNote
{
    /**
     * Permanently delete a note (force delete)
     *
     * @return array{deleted_files_count: int}
     */
    public function execute(string $noteId): array
    {
        $note = Note::withTrashed()->findOrFail($noteId);

        $deletedFilesCount = $this->deleteAllFiles($note->id);

        // Detach all tags
        TaggableRelation::where('related_type', 'note')
            ->where('related_id', $note->id)
            ->delete();

        // Permanently delete the note
        $note->forceDelete();

        return [
            'deleted_files_count' => $deletedFilesCount,
        ];
    }

    /**
     * Delete all associated files from S3
     */
    protected function deleteAllFiles(string $noteId): int
    {
        $files = File::where('related_type', 'note')
            ->where('related_id', $noteId)
            ->get();

        $deletedFilesCount = 0;

        foreach ($files as $file) {
            try {
                Storage::disk('s3')->delete($file->s3_key);
                $file->delete();
                $deletedFilesCount++;
            } catch (\Exception $e) {
                Log::error('Failed to delete file', [
                    'file_id' => $file->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $deletedFilesCount;
    }
}
