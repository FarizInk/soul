<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class RestoreDatabase extends Command
{
    protected $signature = 'db:restore
                            {backup? : Backup filename or index number from db:list}
                            {--path= : Direct path to backup file}
                            {--disk= : Backup disk to use (default: from BACKUP_DISK env)}';

    protected $description = 'Restore database from backup (supports local and S3)';

    private bool $isS3Backup;

    private string $backupDisk;

    public function handle(): int
    {
        $backupType = $this->option('disk') ?? env('BACKUP_DISK', 'local');
        $this->isS3Backup = $backupType === 's3';
        $this->backupDisk = $this->isS3Backup ? 'backup_s3' : 'backup_local';

        if (! $this->argument('backup') && ! $this->option('path')) {
            return $this->listBackups();
        }

        $backupPath = $this->getBackupPath();

        if (! $backupPath) {
            $this->error('Backup file not found.');

            return Command::FAILURE;
        }

        $this->info("Restoring from: {$this->getBackupName()}");

        if (! $this->option('no-interaction')) {
            if (! $this->confirm('This will REPLACE your current database. Continue?', false)) {
                $this->info('Restore cancelled.');

                return Command::SUCCESS;
            }
        }

        return $this->restore($backupPath);
    }

    private function listBackups(): int
    {
        $backupType = env('BACKUP_DISK', 'local');
        $this->info("Backup type: <info>{$backupType}</info>");
        $this->newLine();

        $appName = config('backup.name', env('APP_NAME', 'laravel-backup'));
        $files = $this->getBackupFiles($appName);

        if (empty($files)) {
            $this->warn('No backups found.');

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

    private function getBackupFiles(string $appName): array
    {
        if ($this->isS3Backup) {
            $prefix = $appName;
            $files = Storage::disk($this->backupDisk)->files($prefix);

            $result = [];
            foreach ($files as $file) {
                if (str_ends_with($file, '.zip')) {
                    try {
                        $size = Storage::disk($this->backupDisk)->size($file);
                        $lastModified = Storage::disk($this->backupDisk)->lastModified($file);
                        $date = date('Y-m-d H:i:s', $lastModified);
                    } catch (\Exception $e) {
                        $size = 0;
                        $date = 'Unknown';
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

    private function getBackupPath(): ?string
    {
        if ($path = $this->option('path')) {
            return File::exists($path) ? $path : null;
        }

        $backup = $this->argument('backup');
        $appName = config('backup.name', env('APP_NAME', 'laravel-backup'));

        // If backup argument is a number, resolve it from the list
        if (is_numeric($backup)) {
            $files = $this->getBackupFiles($appName);
            $index = (int) $backup - 1;

            if (! isset($files[$index])) {
                $this->error("Backup index [{$backup}] not found. Run db:list to see available backups.");

                return null;
            }

            return $files[$index]['path'];
        }

        if (! str_ends_with($backup, '.zip')) {
            $backup .= '.zip';
        }

        if ($this->isS3Backup) {
            $prefix = $appName;
            $path = $prefix.'/'.$backup;

            return $path;
        } else {
            $backupRoot = config('filesystems.disks.backup_local.root', base_path('backup'));
            $backupPath = $backupRoot.'/'.$appName.'/'.$backup;

            if (File::exists($backupPath)) {
                return $backupPath;
            }

            return null;
        }
    }

    private function getBackupName(): string
    {
        return $this->argument('backup') ?? $this->option('path') ?? 'backup';
    }

    private function restore(string $backupPath): int
    {
        $this->info('Extracting backup...');

        $tempDir = storage_path('app/backup-temp-restore');
        File::ensureDirectoryExists($tempDir);

        if ($this->isS3Backup) {
            $this->info('Downloading from S3...');

            try {
                $content = Storage::disk($this->backupDisk)->get($backupPath);

                if ($content === false || $content === null) {
                    $this->error('Failed to download backup from S3 — empty or null response.');
                    File::deleteDirectory($tempDir);

                    return Command::FAILURE;
                }

                $zipPath = $tempDir.'/backup.zip';
                File::put($zipPath, $content);
                $this->info('Downloaded '.round(strlen($content) / 1024, 2).' KB from S3.');
            } catch (\Exception $e) {
                $this->error('Failed to download backup from S3: '.$e->getMessage());
                File::deleteDirectory($tempDir);

                return Command::FAILURE;
            }
        } else {
            $zipPath = $backupPath;
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            $this->error('Failed to open backup file.');
            File::deleteDirectory($tempDir);

            return Command::FAILURE;
        }

        $zip->extractTo($tempDir);
        $zip->close();

        // Look for SQL dump in db-dumps folder or root
        $sqlFiles = array_merge(
            File::glob($tempDir.'/db-dumps/*.sql'),
            File::glob($tempDir.'/*.sql'),
            File::glob($tempDir.'/db-dumps/*.sql.gz'),
            File::glob($tempDir.'/*.sql.gz')
        );

        if (empty($sqlFiles)) {
            $this->error('No SQL dump file found in backup.');
            $this->info('Extracted files:');
            foreach (File::allFiles($tempDir) as $file) {
                $this->line('  - '.$file->getRelativePathname());
            }
            File::deleteDirectory($tempDir);

            return Command::FAILURE;
        }

        $sqlFile = $sqlFiles[0];
        $this->info("Found SQL dump: {$sqlFile}");

        $result = $this->importSql($sqlFile);
        File::deleteDirectory($tempDir);

        if ($result) {
            $this->info('Database restored successfully!');

            return Command::SUCCESS;
        }

        $this->error('Failed to restore database.');

        return Command::FAILURE;
    }

    private function importSql(string $sqlFile): bool
    {
        $this->info('Importing SQL dump...');

        $config = config('database.connections.'.config('database.default'));
        $database = $config['database'];
        $username = $config['username'];
        $password = $config['password'];

        $containerName = $this->getMysqlContainerName();

        if ($containerName) {
            $this->info("Using Docker container: {$containerName}");
            $containerSqlPath = '/tmp/restore.sql';
            system("docker cp {$sqlFile} {$containerName}:{$containerSqlPath}", $returnCode);

            if ($returnCode !== 0) {
                $this->error('Failed to copy SQL file to container.');

                return false;
            }

            $command = sprintf(
                'docker exec -i %s mysql -u %s -p%s %s < %s 2>&1',
                $containerName,
                $username,
                $password,
                $database,
                $containerSqlPath
            );
        } else {
            $host = $config['host'] ?? '127.0.0.1';
            $port = $config['port'] ?? 3306;
            $command = sprintf(
                'mysql -h %s -P %s -u %s -p%s %s < %s 2>&1',
                $host,
                $port,
                $username,
                $password,
                $database,
                $sqlFile
            );
        }

        $output = [];
        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            $this->error('MySQL import failed!');
            $this->error(implode("\n", $output));

            return false;
        }

        return true;
    }

    private function getMysqlContainerName(): ?string
    {
        $output = [];
        exec('docker ps --filter "name=mysql" --format "{{.Names}}" 2>/dev/null', $output, $returnCode);

        return $returnCode === 0 && ! empty($output) ? $output[0] : null;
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
