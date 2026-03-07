<?php

namespace App\Actions\Backup;

use Illuminate\Support\Facades\Artisan;

class CreateBackup
{
    /**
     * Create a new database backup.
     *
     * @return array{success: bool, message: string, output?: string}
     */
    public function execute(): array
    {
        try {
            $exitCode = Artisan::call('backup:run', [
                '--only-db' => true,
                '--disable-notifications' => true,
            ]);

            if ($exitCode === 0) {
                return [
                    'success' => true,
                    'message' => 'Backup created successfully.',
                    'output' => Artisan::output(),
                ];
            }

            return [
                'success' => false,
                'message' => 'Failed to create backup.',
                'output' => Artisan::output(),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to create backup: ' . $e->getMessage(),
            ];
        }
    }
}
