<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Actions\Backup\AutoBackupSetting;
use App\Actions\Backup\CreateBackup;
use App\Actions\Backup\DeleteBackup;
use App\Actions\Backup\ListBackups;

class TestAutoBackup extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:test-auto-backup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test auto backup logic manually';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Testing Auto Backup Logic...');
        $this->newLine();

        $setting = new AutoBackupSetting();
        $settings = $setting->get();

        $this->table(
            ['Setting', 'Value'],
            [
                ['Enabled', $settings['enabled'] ? '✓ Yes' : '✗ No'],
                ['Schedule', $settings['schedule']],
                ['Schedule Time', $settings['schedule_time']],
                ['Max Backups', $settings['max_backups']],
                ['Cron Expression', $setting->getCronExpression()],
            ]
        );

        $this->newLine();

        if (!$setting->isEnabled()) {
            $this->warn('Auto backup is DISABLED. Enable it first.');
            return Command::SUCCESS;
        }

        $this->info('Step 1: Creating backup with "auto-" prefix...');

        // Create backup with auto- prefix
        $result = (new CreateBackup())->execute('auto-');

        if (!$result['success']) {
            $this->error('Backup failed: ' . $result['message']);
            if (!empty($result['output'])) {
                $this->error($result['output']);
            }
            return Command::FAILURE;
        }

        if (isset($result['backup'])) {
            $this->info('✓ Backup created: ' . $result['backup']['name']);
            $this->info('  Size: ' . $result['backup']['size_formatted']);
        } else {
            $this->info('✓ Backup created successfully!');
        }
        $this->newLine();

        // Cleanup old auto backups
        $maxBackups = $setting->getMaxBackups();
        $this->info("Step 2: Checking for old auto backups (max: {$maxBackups})...");

        $backups = (new ListBackups())->execute();

        // Get only auto backups
        $autoBackups = array_filter($backups, fn($b) => str_starts_with($b['name'], 'auto-'));

        $this->info('  Total auto backups: ' . count($autoBackups));

        // Sort by date descending
        usort($autoBackups, fn($a, $b) => strtotime($b['date']) - strtotime($a['date']));

        // Delete excess backups (keep newest ones)
        if (count($autoBackups) > $maxBackups) {
            $toDelete = array_slice($autoBackups, $maxBackups);
            $this->warn("  Deleting " . count($toDelete) . " old auto backup(s)...");

            foreach ($toDelete as $backup) {
                $this->info("    - Deleting: {$backup['name']}");
                (new DeleteBackup())->execute($backup['name']);
            }
        } else {
            $this->info('  No cleanup needed.');
        }

        $this->newLine();
        $this->info('✓ Auto backup completed successfully!');

        $this->newLine();
        $this->info('Current auto backups:');
        $autoBackups = array_filter((new ListBackups())->execute(), fn($b) => str_starts_with($b['name'], 'auto-'));
        usort($autoBackups, fn($a, $b) => strtotime($b['date']) - strtotime($a['date']));

        if (empty($autoBackups)) {
            $this->warn('  No auto backups found.');
        } else {
            foreach ($autoBackups as $backup) {
                $this->info("  - {$backup['name']} ({$backup['size_formatted']})");
            }
        }

        return Command::SUCCESS;
    }
}
