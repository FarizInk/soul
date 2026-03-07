<?php

namespace App\Actions\Backup;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class DeleteBackup
{
    /**
     * Delete a backup file.
     *
     * @param string $backupFile
     * @return array{success: bool, message: string}
     */
    public function execute(string $backupFile): array
    {
        $backupType = config('backup.disk', env('BACKUP_DISK', 'local'));
        $isS3Backup = $backupType === 's3';
        $backupDisk = $isS3Backup ? 'backup_s3' : 'backup_local';

        $appName = config('backup.name', env('APP_NAME', 'laravel-backup'));

        if (!str_ends_with($backupFile, '.zip')) {
            $backupFile .= '.zip';
        }

        if ($isS3Backup) {
            $path = $appName . '/' . $backupFile;

            if (!Storage::disk($backupDisk)->exists($path)) {
                return [
                    'success' => false,
                    'message' => 'Backup file not found.',
                ];
            }

            Storage::disk($backupDisk)->delete($path);
        } else {
            $backupRoot = config('filesystems.disks.backup_local.root', base_path('backup'));
            $backupPath = $backupRoot . '/' . $appName . '/' . $backupFile;

            if (!File::exists($backupPath)) {
                return [
                    'success' => false,
                    'message' => 'Backup file not found.',
                ];
            }

            File::delete($backupPath);
        }

        return [
            'success' => true,
            'message' => 'Backup deleted successfully.',
        ];
    }
}
