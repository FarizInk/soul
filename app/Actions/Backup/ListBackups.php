<?php

namespace App\Actions\Backup;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class ListBackups
{
    public function execute(): array
    {
        $backupType = config('backup.disk', env('BACKUP_DISK', 'local'));
        $isS3Backup = $backupType === 's3';
        $backupDisk = $isS3Backup ? 'backup_s3' : 'backup_local';

        $appName = config('backup.name', env('APP_NAME', 'laravel-backup'));
        $files = $this->getBackupFiles($appName, $backupDisk, $isS3Backup);

        return array_map(function ($file) {
            return [
                'name' => $file['name'],
                'path' => $file['path'],
                'size' => $file['size'],
                'date' => $file['date'],
                'size_formatted' => $this->formatSize($file['size']),
            ];
        }, $files);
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
