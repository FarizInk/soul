<?php

namespace App\Http\Controllers\Web;

use App\Actions\Backup\CreateBackup;
use App\Actions\Backup\DeleteBackup;
use App\Actions\Backup\ListBackups;
use App\Actions\Backup\RestoreBackup;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BackupController extends Controller
{
    public function index(): \Inertia\Response
    {
        $backups = (new ListBackups())->execute();
        $backupDisk = config('backup.disk', env('BACKUP_DISK', 'local'));

        return Inertia::render('backups/index', [
            'backups' => $backups,
            'disk' => $backupDisk,
        ]);
    }

    public function store(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $result = (new CreateBackup())->execute();

        if ($result['success']) {
            return redirect()->route('backups.index')->with('result', 'Backup created successfully.');
        }

        return redirect()->route('backups.index')->with('error', $result['message'] ?? 'Failed to create backup.');
    }

    public function restore(Request $request, string $backup): \Symfony\Component\HttpFoundation\Response
    {
        $result = (new RestoreBackup())->execute($backup);

        if ($result['success']) {
            return redirect()->route('backups.index')->with('result', 'Database restored successfully.');
        }

        return redirect()->route('backups.index')->with('error', $result['message'] ?? 'Failed to restore database.');
    }

    public function destroy(Request $request, string $backup): \Symfony\Component\HttpFoundation\Response
    {
        $result = (new DeleteBackup())->execute($backup);

        if ($result['success']) {
            return redirect()->route('backups.index')->with('result', 'Backup deleted successfully.');
        }

        return redirect()->route('backups.index')->with('error', $result['message'] ?? 'Failed to delete backup.');
    }
}
