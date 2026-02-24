<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class DbList extends Command
{
    protected $signature = 'db:list
                            {--latest-only : Only output the latest backup filename}
                            {--disk= : Backup disk to use (default: from BACKUP_DISK env)}';

    protected $description = 'List available database backups (supports local and S3)';

    public function handle(): int
    {
        $backupType = $this->option('disk') ?? env('BACKUP_DISK', 'local');
        $isS3Backup = $backupType === 's3';
        $backupDisk = $isS3Backup ? 'backup_s3' : 'backup_local';

        $this->info("Backup disk: <info>{$backupType}</info>");
        $this->newLine();

        $appName = config('backup.name', env('APP_NAME', 'laravel-backup'));
        $files = $this->getBackupFiles($appName, $backupDisk, $isS3Backup);

        if (empty($files)) {
            $this->warn('No backups found.');
            return Command::SUCCESS;
        }

        if ($this->option('latest-only')) {
            $this->line($files[0]['name']);
            return Command::SUCCESS;
        }

        $this->info('Available backups:');
        $this->newLine();

        foreach ($files as $index => $file) {
            $size = $this->formatSize($file['size']);
            $date = $file['date'];
            $name = $file['name'];

            $this->line("  <fg=green>[" . ($index + 1) . "]</> {$name}");
            $this->line("      Size: {$size} | Date: {$date}");
        }

        $this->newLine();

        return Command::SUCCESS;
    }

    private function getBackupFiles(string $appName, string $backupDisk, bool $isS3Backup): array
    {
        if ($isS3Backup) {
            // S3 - backups are stored at {APP_NAME}/ directly in bucket root
            $prefix = $appName;
            $files = Storage::disk($backupDisk)->files($prefix);

            $result = [];
            foreach ($files as $file) {
                if (str_ends_with($file, '.zip')) {
                    // Try to get metadata, fallback to filename timestamp
                    try {
                        $size = Storage::disk($backupDisk)->size($file);
                        $lastModified = Storage::disk($backupDisk)->lastModified($file);
                        $date = date('Y-m-d H:i:s', $lastModified);
                    } catch (\Exception $e) {
                        $size = 0;
                        // Extract timestamp from filename: 2026-02-23-19-07-30
                        $date = 'Unknown';
                        if (preg_match('/(\d{4}-\d{2}-\d{2}-\d{2}-\d{2}-\d{2})/', basename($file), $matches)) {
                            $timestamp = str_replace('-', '', $matches[1]);
                            $timestamp = substr($timestamp, 0, 4) . '-' . substr($timestamp, 4, 2) . '-' . substr($timestamp, 6, 2) .
                                         ' ' . substr($timestamp, 8, 2) . ':' . substr($timestamp, 10, 2) . ':' . substr($timestamp, 12, 2);
                            $date = $timestamp;
                        }
                    }

                    $result[] = [
                        'name' => basename($file),
                        'path' => $file,
                        'size' => $size,
                        'date' => $date,
                    ];
                }
            }

            // Sort by date descending (try to parse dates)
            usort($result, fn($a, $b) => strtotime($b['date']) - strtotime($a['date']));

            return $result;
        } else {
            // Local - use File facade
            $backupRoot = config('filesystems.disks.backup_local.root', base_path('backup'));
            $backupPath = $backupRoot . '/' . $appName;

            if (!File::exists($backupPath)) {
                return [];
            }

            $localFiles = File::glob($backupPath . '/*.zip');
            $result = [];

            foreach ($localFiles as $file) {
                $result[] = [
                    'name' => basename($file),
                    'path' => $file,
                    'size' => File::size($file),
                    'date' => date('Y-m-d H:i:s', filemtime($file)),
                ];
            }

            // Sort by date descending
            usort($result, fn($a, $b) => strtotime($b['date']) - strtotime($a['date']));

            return $result;
        }
    }

    private function formatSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, 2) . ' ' . $units[$i];
    }
}
