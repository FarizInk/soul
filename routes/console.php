<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Actions\Backup\AutoBackupSetting;
use App\Actions\Backup\CreateBackup;
use App\Actions\Backup\DeleteBackup;
use App\Actions\Backup\ListBackups;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Auto Backup Scheduler - define schedule without DB queries during build
$schedule = Schedule::call(function () {
    $setting = new AutoBackupSetting();

    if (!$setting->isEnabled()) {
        return;
    }

    // Create backup with auto- prefix
    $result = (new CreateBackup())->execute('auto-');

    if (!$result['success']) {
        \Log::error('Auto backup failed: ' . $result['message']);
        return;
    }

    // Cleanup old auto backups
    $maxBackups = $setting->getMaxBackups();
    $backups = (new ListBackups())->execute();

    // Get only auto backups
    $autoBackups = array_filter($backups, fn($b) => str_starts_with($b['name'], 'auto-'));

    // Sort by date descending
    usort($autoBackups, fn($a, $b) => strtotime($b['date']) - strtotime($a['date']));

    // Delete excess backups (keep newest ones)
    if (count($autoBackups) > $maxBackups) {
        $toDelete = array_slice($autoBackups, $maxBackups);
        foreach ($toDelete as $backup) {
            (new DeleteBackup())->execute($backup['name']);
            \Log::info('Deleted old auto backup: ' . $backup['name']);
        }
    }

    \Log::info('Auto backup completed successfully.');
})->name('auto-backup')->withoutOverlapping();

// Set cron expression dynamically without querying DB during build
$schedule->cron('0 0 * * *'); // Default midnight, will be overridden in AppServiceProvider if needed
