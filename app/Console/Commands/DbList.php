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

        $this->info("Backup disk: {$backupType}");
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

            $this->line('  <fg=green>['.($index + 1)."]</> {$name}");
            $this->line("      Size: {$size} | Date: {$date}");
        }

        $this->newLine();

        return Command::SUCCESS;
    }

    private function getBackupFiles(string $appName, string $backupDisk, bool $isS3Backup): array
    {
        if ($isS3Backup) {
            $prefix = $appName;
            $files = Storage::disk($backupDisk)->files($prefix);

            $result = [];
            foreach ($files as $file) {
                if (str_ends_with($file, '.zip')) {
                    $size = 0;
                    $date = 'Unknown';

                    try {
                        $size = Storage::disk($backupDisk)->size($file);
                    } catch (\Exception $e) {
                        // Fallback: try to get size from response headers or use 0
                        try {
                            $stream = Storage::disk($backupDisk)->readStream($file);
                            if ($stream) {
                                $stat = fstat($stream);
                                if ($stat) {
                                    $size = $stat['size'];
                                }
                                fclose($stream);
                            }
                        } catch (\Exception $e2) {
                            // Keep size as 0
                        }
                    }

                    try {
                        $lastModified = Storage::disk($backupDisk)->lastModified($file);
                        $date = date('Y-m-d H:i:s', $lastModified);
                    } catch (\Exception $e) {
                        if (preg_match('/(\d{4}-\d{2}-\d{2}-\d{2}-\d{2}-\d{2})/', basename($file), $matches)) {
                            $timestamp = str_replace('-', '', $matches[1]);
                            $timestamp = substr($timestamp, 0, 4).'-'.substr($timestamp, 4, 2).'-'.substr($timestamp, 6, 2).
                                         ' '.substr($timestamp, 8, 2).':'.substr($timestamp, 10, 2).':'.substr($timestamp, 12, 2);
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

            usort($result, fn ($a, $b) => strtotime($b['date']) - strtotime($a['date']));

            return $result;
        } else {
            $backupRoot = config('filesystems.disks.backup_local.root', base_path('backup'));
            $backupPath = $backupRoot.'/'.$appName;

            if (! File::exists($backupPath)) {
                return [];
            }

            $localFiles = File::glob($backupPath.'/*.zip');
            $result = [];

            foreach ($localFiles as $file) {
                $result[] = [
                    'name' => basename($file),
                    'path' => $file,
                    'size' => File::size($file),
                    'date' => date('Y-m-d H:i:s', filemtime($file)),
                ];
            }

            usort($result, fn ($a, $b) => strtotime($b['date']) - strtotime($a['date']));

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

        return round($bytes, 2).' '.$units[$i];
    }
}
