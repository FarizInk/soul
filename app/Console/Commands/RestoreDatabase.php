<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class RestoreDatabase extends Command
{
    protected $signature = 'db:restore
                            {backup? : Backup filename}
                            {--path= : Direct path to backup file}';

    protected $description = 'Restore database from backup';

    public function handle(): int
    {
        if (!$this->argument('backup') && !$this->option('path')) {
            return $this->listBackups();
        }

        $backupPath = $this->getBackupPath();

        if (!$backupPath || !File::exists($backupPath)) {
            $this->error("Backup file not found: {$backupPath}");
            return Command::FAILURE;
        }

        $this->info("Restoring from: {$backupPath}");

        if (!$this->confirm('This will REPLACE your current database. Continue?', false)) {
            $this->info('Restore cancelled.');
            return Command::SUCCESS;
        }

        return $this->restore($backupPath);
    }

    private function listBackups(): int
    {
        $backupPath = $this->getBackupDirectory();

        if (!File::exists($backupPath)) {
            $this->warn('No backups directory found.');
            return Command::SUCCESS;
        }

        $files = File::glob($backupPath . '/*.zip');

        if (empty($files)) {
            $this->warn('No backups found.');
            return Command::SUCCESS;
        }

        usort($files, fn($a, $b) => filemtime($b) - filemtime($a));

        $this->info('Available backups:');
        $this->newLine();

        foreach ($files as $index => $file) {
            $size = $this->formatSize(File::size($file));
            $date = date('Y-m-d H:i:s', filemtime($file));
            $name = basename($file);

            $this->line("  <fg=green>[" . ($index + 1) . "]</> {$name}");
            $this->line("      Size: {$size} | Date: {$date}");
        }

        $this->newLine();

        return Command::SUCCESS;
    }

    private function getBackupDirectory(): string
    {
        $appName = config('backup.name', env('APP_NAME', 'laravel-backup'));

        // Use the 'backup' disk root path from filesystems config
        $backupRoot = config('filesystems.disks.backup.root');

        return $backupRoot . '/' . $appName;
    }

    private function getBackupPath(): ?string
    {
        if ($path = $this->option('path')) {
            return File::exists($path) ? $path : null;
        }

        $backup = $this->argument('backup');

        if (!str_ends_with($backup, '.zip')) {
            $backup .= '.zip';
        }

        $backupPath = $this->getBackupDirectory() . '/' . $backup;

        return File::exists($backupPath) ? $backupPath : null;
    }

    private function restore(string $backupPath): int
    {
        $this->info('Extracting backup...');

        $tempDir = storage_path('app/backup-temp-restore');
        File::ensureDirectoryExists($tempDir);

        $zip = new ZipArchive;
        if ($zip->open($backupPath) !== true) {
            $this->error('Failed to open backup file.');
            return Command::FAILURE;
        }

        $zip->extractTo($tempDir);
        $zip->close();

        // Look for SQL dump in db-dumps folder or root
        $sqlFiles = array_merge(
            File::glob($tempDir . '/db-dumps/*.sql'),
            File::glob($tempDir . '/*.sql'),
            File::glob($tempDir . '/db-dumps/*.sql.gz'),
            File::glob($tempDir . '/*.sql.gz')
        );

        if (empty($sqlFiles)) {
            $this->error('No SQL dump file found in backup.');
            $this->info('Extracted files:');
            foreach (File::allFiles($tempDir) as $file) {
                $this->line('  - ' . $file->getRelativePathname());
            }
            File::deleteDirectory($tempDir);
            return Command::FAILURE;
        }

        $sqlFile = $sqlFiles[0];
        $this->info("Found SQL dump: " . $sqlFile);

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

        $config = config('database.connections.' . config('database.default'));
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
        exec('docker ps --filter "ancestor=mysql" --format "{{.Names}}" 2>/dev/null', $output, $returnCode);
        return $returnCode === 0 && !empty($output) ? $output[0] : null;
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
