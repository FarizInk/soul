<?php

namespace App\Actions\Backup;

use Illuminate\Support\Facades\Artisan;

class RestoreBackup
{
    /**
     * Restore database from a backup file.
     *
     * @return array{success: bool, message: string, output?: string}
     */
    public function execute(string $backupFile): array
    {
        try {
            $backupType = config('backup.disk', env('BACKUP_DISK', 'local'));

            $exitCode = Artisan::call('db:restore', [
                'backup' => $backupFile,
                '--disk' => $backupType,
                // Keep live runtime state (incl. the admin's own session); the
                // backup's queue/cache/failed_jobs rows are not worth restoring.
                '--skip-runtime-tables' => true,
                '--no-interaction' => true,
            ]);

            if ($exitCode === 0) {
                return [
                    'success' => true,
                    'message' => 'Database restored successfully.',
                    'output' => Artisan::output(),
                ];
            }

            $output = Artisan::output();

            return [
                'success' => false,
                'message' => $this->failureMessage($output),
                'output' => $output,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to restore database: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Surface the command's own reason (e.g. "SQLite import failed: …")
     * instead of a bare "Failed to restore database.".
     */
    private function failureMessage(string $output): string
    {
        $lines = array_values(array_filter(
            array_map('trim', explode("\n", $output)),
            fn (string $line) => $line !== '' && ! str_starts_with($line, 'Failed to restore database'),
        ));

        $reason = $lines === [] ? null : end($lines);

        return $reason ? 'Failed to restore database: '.$reason : 'Failed to restore database.';
    }
}
