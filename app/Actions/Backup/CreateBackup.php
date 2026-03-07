<?php

namespace App\Actions\Backup;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CreateBackup
{
    /**
     * Create a new database backup.
     *
     * @param string|null $prefix Optional prefix for the backup filename
     * @return array{success: bool, message: string, output?: string, backup?: array{name: string, path: string, size: int, date: string, size_formatted: string}}
     */
    public function execute(?string $prefix = null): array
    {
        try {
            $exitCode = Artisan::call('backup:run', [
                '--only-db' => true,
                '--disable-notifications' => true,
            ]);

            if ($exitCode !== 0) {
                return [
                    'success' => false,
                    'message' => 'Failed to create backup.',
                    'output' => Artisan::output(),
                ];
            }

            // Get the disk where backups are stored
            $disk = config('backup.backup.destination.disks')[0] ?? 'backup_s3';
            $storage = Storage::disk($disk);

            // Find the most recently created backup
            $backups = (new ListBackups())->execute();

            if (empty($backups)) {
                return [
                    'success' => false,
                    'message' => 'Backup was created but could not be found.',
                ];
            }

            // Get the latest backup
            $latestBackup = $backups[0];

            // If prefix is provided and the backup doesn't already have it, rename
            if ($prefix && !str_starts_with($latestBackup['name'], $prefix)) {
                $oldName = $latestBackup['name'];
                $newName = $prefix . $oldName;

                // Get the directory from the path
                $directory = dirname($latestBackup['path']);
                if ($directory === '.') {
                    $directory = '';
                }

                // Copy with new name
                $oldPath = $directory ? $directory . '/' . $oldName : $oldName;
                $newPath = $directory ? $directory . '/' . $newName : $newName;

                if ($storage->exists($oldPath)) {
                    $content = $storage->get($oldPath);
                    $storage->put($newPath, $content);
                    $storage->delete($oldPath);

                    // Update the backup info with new name
                    $latestBackup['name'] = $newName;
                    $latestBackup['path'] = $newPath;
                }
            }

            return [
                'success' => true,
                'message' => 'Backup created successfully.',
                'backup' => $latestBackup,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to create backup: ' . $e->getMessage(),
            ];
        }
    }
}
