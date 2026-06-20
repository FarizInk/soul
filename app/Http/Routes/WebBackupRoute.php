<?php

namespace App\Http\Routes;

use App\Http\Controllers\Web\BackupController;
use Dentro\Yalr\BaseRoute;

class WebBackupRoute extends BaseRoute
{
    public function register(): void
    {
        $this->router->middleware('auth')->prefix('backups')->group(function (): void {
            $this->router->get('/', [BackupController::class, 'index'])->name('backups.index');
            $this->router->get('/list', [BackupController::class, 'list'])->name('backups.list');
            $this->router->post('/', [BackupController::class, 'store'])->name('backups.store');
            $this->router->post('/settings', [BackupController::class, 'settings'])->name('backups.settings');
            $this->router->get('/{backup}/download', [BackupController::class, 'download'])->name('backups.download');
            $this->router->post('/{backup}/restore', [BackupController::class, 'restore'])->name('backups.restore');
            $this->router->delete('/{backup}', [BackupController::class, 'destroy'])->name('backups.destroy');
        });
    }
}
