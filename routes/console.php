<?php

use App\Actions\Backup\AutoBackupSetting;
use App\Actions\Backup\CreateBackup;
use App\Actions\Backup\DeleteBackup;
use App\Actions\Backup\ListBackups;
use App\Actions\TempUpload\CleanupExpired;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Auto-summarize notes that have a link but no link_summarize yet.
// Backstop for notes whose initial SummarizeLinkJob failed (e.g. 9router timed out).
Schedule::command('notes:summarize-pending')->everyFifteenMinutes()->withoutOverlapping();

// Keep failed_jobs small: every row stores a full exception trace, and the table
// is part of the database backup.
Schedule::command('queue:prune-failed', ['--hours' => 168])->daily();

// Auto Backup Scheduler - define schedule without DB queries during build
$schedule = Schedule::call(function () {
    // Disable auto backup in local environment
    if (app()->environment('local')) {
        return;
    }

    $setting = new AutoBackupSetting;

    if (! $setting->isEnabled()) {
        return;
    }

    // Create backup with auto- prefix
    $result = (new CreateBackup)->execute('auto-');

    if (! $result['success']) {
        Log::error('Auto backup failed: '.$result['message']);

        return;
    }

    // Cleanup old auto backups
    $maxBackups = $setting->getMaxBackups();
    $backups = (new ListBackups)->execute();

    // Get only auto backups
    $autoBackups = array_filter($backups, fn ($b) => str_starts_with($b['name'], 'auto-'));

    // Sort by date descending
    usort($autoBackups, fn ($a, $b) => strtotime($b['date']) - strtotime($a['date']));

    // Delete excess backups (keep newest ones)
    if (count($autoBackups) > $maxBackups) {
        $toDelete = array_slice($autoBackups, $maxBackups);
        foreach ($toDelete as $backup) {
            (new DeleteBackup)->execute($backup['name']);
            Log::info('Deleted old auto backup: '.$backup['name']);
        }
    }

    Log::info('Auto backup completed successfully.');
})->name('auto-backup')->withoutOverlapping();

// Set cron expression dynamically without querying DB during build
$schedule->cron('0 0 * * *'); // Default midnight, will be overridden in AppServiceProvider if needed

// Temp Upload Cleanup - delete expired files and shortlinks every hour
Schedule::call(function () {
    $result = (new CleanupExpired)->execute();

    if ($result['deleted_files_count'] > 0 || $result['deleted_shortlinks_count'] > 0) {
        Log::info('Temp upload cleanup completed', [
            'deleted_files_count' => $result['deleted_files_count'],
            'deleted_shortlinks_count' => $result['deleted_shortlinks_count'],
            'deleted_s3_keys_count' => count($result['deleted_s3_keys']),
        ]);
    }

    if (! empty($result['errors'])) {
        Log::error('Temp upload cleanup errors', ['errors' => $result['errors']]);
    }
})->name('temp-upload-cleanup')->hourly()->withoutOverlapping();
