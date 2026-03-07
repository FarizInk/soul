<?php

namespace App\Actions\Backup;

use Illuminate\Support\Facades\Artisan;

class RestoreBackup
{
    /**
     * Restore database from a backup file.
     *
     * @param string $backupFile
     * @return array{success: bool, message: string, output?: string}
     */
    public function execute(string $backupFile): array
    {
        try {
            $backupType = config('backup.disk', env('BACKUP_DISK', 'local'));

            $exitCode = Artisan::call('db:restore', [
                'backup' => $backupFile,
                '--disk' => $backupType,
                '--no-interaction' => true,
            ]);

            if ($exitCode === 0) {
                return [
                    'success' => true,
                    'message' => 'Database restored successfully.',
                    'output' => Artisan::output(),
                ];
            }

            return [
                'success' => false,
                'message' => 'Failed to restore database.',
                'output' => Artisan::output(),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to restore database: ' . $e->getMessage(),
            ];
        }
    }
}
