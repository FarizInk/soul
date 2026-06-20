<?php

namespace App\Http\Controllers\Web;

use App\Actions\Backup\AutoBackupSetting;
use App\Actions\Backup\CreateBackup;
use App\Actions\Backup\DeleteBackup;
use App\Actions\Backup\ListBackups;
use App\Actions\Backup\RestoreBackup;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class BackupController extends Controller
{
    public function index(): Response
    {
        $backupDisk = config('backup.disk', env('BACKUP_DISK', 'local'));
        $autoBackupSetting = new AutoBackupSetting;

        return Inertia::render('backups/index', [
            'disk' => $backupDisk,
            'settings' => $autoBackupSetting->get(),
            'server_time' => now()->format('Y-m-d H:i:s T'),
            'auto_backup_disabled_reason' => app()->environment('local')
                ? 'Auto backup is disabled in local development environment to prevent unnecessary disk usage.'
                : null,
        ]);
    }

    /**
     * Backup list as JSON — loaded client-side (axios) so the page renders
     * immediately without waiting on the (potentially slow) external disk read.
     */
    public function list(): JsonResponse
    {
        return response()->json([
            'backups' => (new ListBackups)->execute(),
        ]);
    }

    public function settings(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $setting = new AutoBackupSetting;
        $setting->update($request->only(['enabled', 'schedule', 'schedule_time', 'max_backups']));

        return redirect()->route('backups.index')->with('result', 'Auto backup settings updated.');
    }

    public function download(Request $request, string $backup): \Symfony\Component\HttpFoundation\Response
    {
        $backupSetting = new AutoBackupSetting;
        $backupType = config('backup.disk', env('BACKUP_DISK', 'local'));
        $isS3Backup = $backupType === 's3';
        $backupDisk = $isS3Backup ? 'backup_s3' : 'backup_local';
        $appName = config('backup.name', env('APP_NAME', 'laravel-backup'));

        if (! str_ends_with($backup, '.zip')) {
            $backup .= '.zip';
        }

        if ($isS3Backup) {
            $path = $appName.'/'.$backup;

            if (! Storage::disk($backupDisk)->exists($path)) {
                return redirect()->route('backups.index')->with('error', 'Backup file not found.');
            }

            $file = Storage::disk($backupDisk)->get($path);
            $mimeType = Storage::disk($backupDisk)->mimeType($path);

            return response()->streamDownload(function () use ($file) {
                echo $file;
            }, $backup, ['Content-Type' => $mimeType]);
        } else {
            $backupRoot = config('filesystems.disks.backup_local.root', base_path('backup'));
            $backupPath = $backupRoot.'/'.$appName.'/'.$backup;

            if (! file_exists($backupPath)) {
                return redirect()->route('backups.index')->with('error', 'Backup file not found.');
            }

            return response()->download($backupPath, $backup);
        }
    }

    public function store(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $result = (new CreateBackup)->execute();

        if ($result['success']) {
            return redirect()->route('backups.index')->with('result', 'Backup created successfully.');
        }

        return redirect()->route('backups.index')->with('error', $result['message'] ?? 'Failed to create backup.');
    }

    public function restore(Request $request, string $backup): \Symfony\Component\HttpFoundation\Response
    {
        $result = (new RestoreBackup)->execute($backup);

        if ($result['success']) {
            return redirect()->route('backups.index')->with('result', 'Database restored successfully.');
        }

        return redirect()->route('backups.index')->with('error', $result['message'] ?? 'Failed to restore database.');
    }

    public function destroy(Request $request, string $backup): \Symfony\Component\HttpFoundation\Response
    {
        $result = (new DeleteBackup)->execute($backup);

        if ($result['success']) {
            return redirect()->route('backups.index')->with('result', 'Backup deleted successfully.');
        }

        return redirect()->route('backups.index')->with('error', $result['message'] ?? 'Failed to delete backup.');
    }
}
