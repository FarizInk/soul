<?php

namespace App\Actions\Backup;

use App\Models\Metadata;

class AutoBackupSetting
{
    private const METADATA_NAME = 'auto-backup-setting';

    /**
     * Get auto backup settings with defaults.
     *
     * @return array{enabled: bool, schedule: string, schedule_time: string, max_backups: int}
     */
    public function get(): array
    {
        $metadata = Metadata::where('name', self::METADATA_NAME)->first();

        return [
            'enabled' => $metadata?->data['enabled'] ?? true,
            'schedule' => $metadata?->data['schedule'] ?? 'daily',
            'schedule_time' => $metadata?->data['schedule_time'] ?? '00:00',
            'max_backups' => $metadata?->data['max_backups'] ?? 3,
        ];
    }

    /**
     * Update auto backup settings.
     *
     * @param array{enabled?: bool, schedule?: string, schedule_time?: string, max_backups?: int} $settings
     * @return void
     */
    public function update(array $settings): void
    {
        $current = $this->get();

        Metadata::createOrUpdate(self::METADATA_NAME, [
            'enabled' => $settings['enabled'] ?? $current['enabled'],
            'schedule' => $settings['schedule'] ?? $current['schedule'],
            'schedule_time' => $settings['schedule_time'] ?? $current['schedule_time'],
            'max_backups' => $settings['max_backups'] ?? $current['max_backups'],
        ]);
    }

    /**
     * Check if auto backup is enabled.
     */
    public function isEnabled(): bool
    {
        return $this->get()['enabled'];
    }

    /**
     * Get max backups setting.
     */
    public function getMaxBackups(): int
    {
        return $this->get()['max_backups'];
    }

    /**
     * Get the cron expression for the scheduled backup.
     */
    public function getCronExpression(): string
    {
        $settings = $this->get();

        if (!$settings['enabled']) {
            return '#'; // Disabled
        }

        $time = explode(':', $settings['schedule_time']);
        $hour = $time[0] ?? '0';
        $minute = $time[1] ?? '0';

        return match ($settings['schedule']) {
            'daily' => "{$minute} {$hour} * * *",
            'weekly' => "{$minute} {$hour} * * 0",
            'monthly' => "{$minute} {$hour} 1 * *",
            default => "{$minute} {$hour} * * *",
        };
    }
}
